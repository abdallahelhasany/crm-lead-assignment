<?php

namespace App\Http\Controllers;

use App\Enums\LeadStatus;
use App\Http\Requests\UpdateAvailabilityRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()
            ->withCount([
                'assignments as daily_assignments_count' => fn (Builder $query) => $query->where('created_at', '>=', Carbon::now()->startOfDay()),
                'assignments as monthly_assignments_count' => fn (Builder $query) => $query->where('created_at', '>=', Carbon::now()->startOfMonth()),
                'leads as open_leads_count' => fn (Builder $query) => $query->whereIn('status', [LeadStatus::Assigned->value, LeadStatus::Contacted->value]),
                'leads as breached_leads_count' => fn (Builder $query) => $query
                    ->whereIn('status', [LeadStatus::Assigned->value, LeadStatus::Contacted->value])
                    ->whereNull('first_contacted_at')
                    ->whereNotNull('sla_breached_at'),
            ])
            ->orderByRaw("case when role = 'rep' then 0 when role = 'manager' then 1 else 2 end")
            ->orderBy('name')
            ->get();

        return view('team.index', ['users' => $users]);
    }

    public function updateAvailability(UpdateAvailabilityRequest $request, User $rep): RedirectResponse
    {
        $this->authorize('updateAvailability', $rep);

        $rep->forceFill(['availability' => $request->string('availability')->toString()])->save();

        return back()->with('status', $rep->name.' is now '.strtolower($rep->availability->label()).'.');
    }
}
