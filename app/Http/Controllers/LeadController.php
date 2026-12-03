<?php

namespace App\Http\Controllers;

use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Exceptions\AssignmentRefused;
use App\Http\Requests\CloseLeadRequest;
use App\Http\Requests\ReassignLeadRequest;
use App\Http\Requests\StoreLeadRequest;
use App\Models\Lead;
use App\Models\User;
use App\Services\Assignment\AssignmentEngine;
use App\Services\LeadIntake;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class LeadController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Lead::class);

        $user = $request->user();

        $leads = Lead::query()
            ->with('assignee')
            ->search($request->string('q')->toString())
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', $request->string('status')->toString()))
            ->when($request->filled('rep'), function (Builder $query) use ($request): void {
                $rep = $request->string('rep')->toString();

                $rep === 'none'
                    ? $query->whereNull('assigned_to')
                    : $query->where('assigned_to', $rep);
            })
            ->when($request->filled('region'), fn (Builder $query) => $query->where('region', $request->string('region')->toString()))
            ->when($request->filled('source'), fn (Builder $query) => $query->where('source', $request->string('source')->toString()))
            ->when(! $user->canRouteLeads(), fn (Builder $query) => $query->where('assigned_to', $user->getKey()))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('leads.index', [
            'leads' => $leads,
            'reps' => $this->assignableUsers(),
            'regions' => $this->distinctValues('region'),
            'sources' => $this->distinctValues('source'),
            'filters' => [
                'q' => $request->string('q')->toString(),
                'status' => $request->string('status')->toString(),
                'rep' => $request->string('rep')->toString(),
                'region' => $request->string('region')->toString(),
                'source' => $request->string('source')->toString(),
            ],
        ]);
    }

    public function show(Lead $lead): View
    {
        $this->authorize('view', $lead);

        $lead->load([
            'assignee',
            'events' => fn ($query) => $query->with(['rule', 'fromUser', 'toUser', 'actor']),
        ]);

        return view('leads.show', [
            'lead' => $lead,
            'reps' => $this->assignableUsers(),
        ]);
    }

    public function store(StoreLeadRequest $request, LeadIntake $intake): RedirectResponse
    {
        $this->authorize('create', Lead::class);

        $outcome = $intake->intake($request->validated(), $request->user(), 'website');

        return redirect()
            ->route('leads.show', $outcome->lead)
            ->with('status', $outcome->assigned()
                ? 'Lead created and routed to '.$outcome->assignee->name.'.'
                : 'Lead created, but no rep was eligible, so it is waiting in the queue.')
            ->with('status_detail', $outcome->reason);
    }

    public function reassign(ReassignLeadRequest $request, Lead $lead, AssignmentEngine $engine): RedirectResponse
    {
        $this->authorize('reassign', $lead);

        $rep = User::query()->findOrFail($request->integer('user_id'));

        try {
            $outcome = $engine->assignTo(
                $lead,
                $rep,
                $request->user(),
                $request->string('reason')->toString(),
                $request->boolean('override_cap'),
            );
        } catch (AssignmentRefused $exception) {
            return back()->withInput()->withErrors(['user_id' => $exception->getMessage()]);
        }

        return redirect()
            ->route('leads.show', $outcome->lead)
            ->with('status', 'Lead moved to '.$outcome->assignee?->name.'.')
            ->with('status_detail', $outcome->reason);
    }

    public function contact(Request $request, Lead $lead): RedirectResponse
    {
        $this->authorize('contact', $lead);

        if ($lead->isContacted()) {
            return back()->withErrors(['contact' => 'First contact was already logged.']);
        }

        $lead->forceFill([
            'first_contacted_at' => Carbon::now(),
            'status' => LeadStatus::Contacted,
        ])->save();

        return back()->with('status', 'First contact logged at '.$lead->first_contacted_at?->format('H:i').'. The SLA clock is stopped.');
    }

    public function close(CloseLeadRequest $request, Lead $lead): RedirectResponse
    {
        $this->authorize('close', $lead);

        $status = LeadStatus::from($request->string('status')->toString());

        $meta = $lead->meta ?? [];

        if ($request->filled('note')) {
            $meta['closing_note'] = $request->string('note')->toString();
        }

        $lead->forceFill([
            'status' => $status,
            'meta' => $meta,
        ])->save();

        return back()->with('status', 'Lead marked as '.strtolower($status->label()).'.');
    }

    public function retry(Lead $lead, AssignmentEngine $engine, Request $request): RedirectResponse
    {
        $this->authorize('reassign', $lead);

        $outcome = $engine->assign($lead, $request->user());

        return redirect()
            ->route('leads.show', $outcome->lead)
            ->with('status', $outcome->assigned()
                ? 'Routed to '.$outcome->assignee->name.'.'
                : 'Still nobody eligible. The lead stays in the queue.')
            ->with('status_detail', $outcome->reason);
    }

    /**
     * @return Collection<int, User>
     */
    private function assignableUsers(): Collection
    {
        return User::query()
            ->whereIn('role', [UserRole::Rep->value, UserRole::Manager->value])
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, string>
     */
    private function distinctValues(string $column): Collection
    {
        return Lead::query()
            ->whereNotNull($column)
            ->distinct()
            ->orderBy($column)
            ->pluck($column)
            ->filter()
            ->values();
    }
}
