<?php

namespace App\Http\Controllers;

use App\Enums\RuleField;
use App\Enums\RuleOperator;
use App\Enums\RuleStrategy;
use App\Enums\UserRole;
use App\Http\Requests\StoreAssignmentRuleRequest;
use App\Http\Requests\UpdateAssignmentRuleRequest;
use App\Models\AssignmentRule;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AssignmentRuleController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', AssignmentRule::class);

        $rules = AssignmentRule::query()
            ->ordered()
            ->with(['pool', 'fixedUser'])
            ->withCount('events')
            ->get();

        return view('rules.index', [
            'rules' => $rules,
            'activeCount' => $rules->where('is_active', true)->count(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', AssignmentRule::class);

        $nextPriority = (int) (AssignmentRule::query()->max('priority') ?? 0) + 1;

        return view('rules.create', [
            'rule' => new AssignmentRule([
                'priority' => $nextPriority,
                'is_active' => true,
                'field' => RuleField::Region,
                'operator' => RuleOperator::Equals,
                'strategy' => RuleStrategy::RoundRobin,
            ]),
            'users' => $this->assignableUsers(),
            'fields' => RuleField::options(),
            'operators' => RuleOperator::options(),
            'strategies' => RuleStrategy::options(),
        ]);
    }

    public function store(StoreAssignmentRuleRequest $request): RedirectResponse
    {
        $this->authorize('create', AssignmentRule::class);

        $rule = DB::transaction(function () use ($request): AssignmentRule {
            $rule = AssignmentRule::create($this->payload($request));
            $rule->pool()->sync($request->input('pool', []));

            return $rule;
        });

        return redirect()
            ->route('rules.index')
            ->with('status', 'Rule "'.$rule->name.'" saved at priority '.$rule->priority.'.');
    }

    public function edit(AssignmentRule $rule): View
    {
        $this->authorize('update', $rule);

        $rule->load('pool');

        return view('rules.edit', [
            'rule' => $rule,
            'users' => $this->assignableUsers(),
            'fields' => RuleField::options(),
            'operators' => RuleOperator::options(),
            'strategies' => RuleStrategy::options(),
        ]);
    }

    public function update(UpdateAssignmentRuleRequest $request, AssignmentRule $rule): RedirectResponse
    {
        $this->authorize('update', $rule);

        DB::transaction(function () use ($request, $rule): void {
            $rule->update($this->payload($request));
            $rule->pool()->sync($request->input('pool', []));
        });

        return redirect()
            ->route('rules.index')
            ->with('status', 'Rule "'.$rule->name.'" updated.');
    }

    public function destroy(AssignmentRule $rule): RedirectResponse
    {
        $this->authorize('delete', $rule);

        $name = $rule->name;
        $rule->delete();

        return redirect()
            ->route('rules.index')
            ->with('status', 'Rule "'.$name.'" deleted. Its past assignments stay in the lead history.');
    }

    public function move(Request $request, AssignmentRule $rule): RedirectResponse
    {
        $this->authorize('update', $rule);

        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];

        DB::transaction(function () use ($rule, $direction): void {
            $ordered = AssignmentRule::query()->ordered()->get()->values()->all();
            $index = null;

            foreach ($ordered as $position => $candidate) {
                if ($candidate->getKey() === $rule->getKey()) {
                    $index = $position;

                    break;
                }
            }

            if ($index === null) {
                return;
            }

            $target = $direction === 'up' ? $index - 1 : $index + 1;

            if ($target < 0 || $target >= count($ordered)) {
                return;
            }

            [$ordered[$index], $ordered[$target]] = [$ordered[$target], $ordered[$index]];

            foreach ($ordered as $position => $candidate) {
                $candidate->forceFill(['priority' => $position + 1])->save();
            }
        });

        return redirect()->route('rules.index')->with('status', 'Rule order updated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Request $request): array
    {
        return [
            'name' => $request->string('name')->toString(),
            'priority' => $request->integer('priority'),
            'is_active' => $request->boolean('is_active'),
            'field' => $request->string('field')->toString(),
            'operator' => $request->string('operator')->toString(),
            'value' => $request->input('field') === RuleField::Any->value ? null : $request->input('value'),
            'strategy' => $request->string('strategy')->toString(),
            'fixed_user_id' => $request->input('strategy') === RuleStrategy::Fixed->value ? $request->integer('fixed_user_id') : null,
        ];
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
}
