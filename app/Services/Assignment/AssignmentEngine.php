<?php

namespace App\Services\Assignment;

use App\Enums\AssignmentType;
use App\Enums\LeadStatus;
use App\Enums\RuleStrategy;
use App\Enums\UserRole;
use App\Exceptions\AssignmentRefused;
use App\Models\AssignmentEvent;
use App\Models\AssignmentRule;
use App\Models\Lead;
use App\Models\User;
use App\Services\Settings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Routes a lead to a rep.
 *
 * Rules are walked in priority order. The first rule that matches the lead
 * supplies the pool of reps and the strategy; the lead goes to the first rep in
 * that pool who is available and under both caps. A rule whose reps are all
 * unavailable falls through to the next matching rule. When nothing fits, the
 * lead is parked in the waiting queue with the reason written down.
 */
class AssignmentEngine
{
    public function __construct(
        private readonly RuleMatcher $matcher,
        private readonly RepSelector $selector,
        private readonly EligibilityChecker $eligibility,
        private readonly Settings $settings,
    ) {}

    /**
     * Route a waiting lead through the rules.
     */
    public function assign(Lead $lead, ?User $actor = null): AssignmentOutcome
    {
        return DB::transaction(function () use ($lead, $actor): AssignmentOutcome {
            $lead = $this->freshLocked($lead);

            if ($lead->assigned_to !== null) {
                return new AssignmentOutcome($lead, $lead->assignee, null, 'The lead already has an owner.');
            }

            return $this->route($lead, [], AssignmentType::Auto, $actor);
        });
    }

    /**
     * Put the lead on a specific rep, chosen by a person.
     */
    public function assignTo(Lead $lead, User $target, ?User $actor, string $reason, bool $allowOverCap = false): AssignmentOutcome
    {
        return DB::transaction(function () use ($lead, $target, $actor, $reason, $allowOverCap): AssignmentOutcome {
            $lead = $this->freshLocked($lead);
            $rep = $this->lockRep((int) $target->getKey());

            if (! $rep->acceptsLeads()) {
                throw AssignmentRefused::unavailable($rep->name, Str::lower($rep->availability->label()));
            }

            $blocked = $this->eligibility->reason($rep);

            if ($blocked !== null && ! $allowOverCap) {
                throw AssignmentRefused::atCapacity($rep->name, $blocked);
            }

            $note = trim($reason);

            if ($blocked !== null) {
                $note .= ' (cap override: '.$blocked.')';
            }

            return $this->commit($lead, $rep, null, AssignmentType::Manual, $note, $actor, [
                'over_cap' => $blocked !== null,
                'cap_note' => $blocked,
            ]);
        });
    }

    /**
     * Escalate a lead whose SLA ran out and route it to a different rep.
     */
    public function reassignForSla(Lead $lead, ?User $actor = null): AssignmentOutcome
    {
        return DB::transaction(function () use ($lead, $actor): AssignmentOutcome {
            $lead = $this->freshLocked($lead);
            $previous = $lead->assigned_to;

            $lead->forceFill([
                'escalation_level' => $lead->escalation_level + 1,
                'sla_breached_at' => Carbon::now(),
            ])->save();

            $prefix = 'SLA breached: no first contact by '.($lead->sla_due_at?->format('H:i') ?? 'the deadline').'. ';

            return $this->route($lead, $previous === null ? [] : [(int) $previous], AssignmentType::SlaEscalation, $actor, $prefix);
        });
    }

    /**
     * @param  list<int>  $excludeIds
     */
    private function route(Lead $lead, array $excludeIds, AssignmentType $type, ?User $actor, string $reasonPrefix = ''): AssignmentOutcome
    {
        $failures = [];

        foreach ($this->rules() as $rule) {
            if (! $this->matcher->matches($rule, $lead)) {
                continue;
            }

            $candidates = $this->candidatesFor($rule);
            $excluded = $excludeIds;

            for ($attempt = 0; $attempt < 5; $attempt++) {
                $selection = $this->selector->select($rule, $candidates, $lead, $excluded);

                if ($selection->user === null) {
                    $failures[$rule->name] = $selection->detail;

                    break;
                }

                // Lock the rep row and re-check, so two workers cannot both take
                // the last slot on the same rep.
                $rep = $this->lockRep((int) $selection->user->getKey());
                $blocked = $this->eligibility->reason($rep);

                if ($blocked === null) {
                    $reason = $reasonPrefix.$this->explain($rule, $selection);

                    if ($failures !== []) {
                        $reason .= ' Skipped earlier: '.$this->summariseSkipped($failures);
                    }

                    return $this->commit($lead, $rep, $rule, $type, $reason, $actor, [
                        'rule' => $rule->name,
                        'strategy' => $rule->strategy->value,
                        'selection' => $selection->detail,
                    ]);
                }

                $failures[$rule->name] = $rep->name.' became unavailable ('.$blocked.').';
                $excluded[] = (int) $rep->getKey();
            }
        }

        if ($failures === []) {
            $failures = ['No rule' => 'no active rule matched this lead.'];
        }

        return $this->returnToQueue($lead, $failures, $actor, $reasonPrefix);
    }

    private function commit(
        Lead $lead,
        User $rep,
        ?AssignmentRule $rule,
        AssignmentType $type,
        string $reason,
        ?User $actor,
        array $meta = [],
    ): AssignmentOutcome {
        $previous = $lead->assigned_to;
        $now = Carbon::now();
        $contacted = $lead->isContacted();

        $lead->forceFill([
            'assigned_to' => $rep->getKey(),
            'status' => $contacted ? LeadStatus::Contacted : LeadStatus::Assigned,
            'assigned_at' => $now,
            'sla_due_at' => $contacted ? $lead->sla_due_at : $now->copy()->addMinutes($this->settings->slaMinutes()),
            'unassigned_reason' => null,
        ])->save();

        $rep->forceFill(['last_assigned_at' => $now])->save();

        AssignmentEvent::create([
            'lead_id' => $lead->getKey(),
            'from_user_id' => $previous,
            'to_user_id' => $rep->getKey(),
            'assignment_rule_id' => $rule?->getKey(),
            'actor_id' => $actor?->getKey(),
            'type' => $type,
            'strategy' => $rule?->strategy,
            'reason' => Str::limit($reason, 480, '...'),
            'meta' => $meta,
        ]);

        return new AssignmentOutcome($lead->fresh(['assignee']), $rep, $rule, $reason, []);
    }

    /**
     * @param  array<string, string>  $failures
     */
    private function returnToQueue(Lead $lead, array $failures, ?User $actor, string $reasonPrefix = ''): AssignmentOutcome
    {
        $previous = $lead->assigned_to;
        $summary = Str::limit($reasonPrefix.$this->summarise($failures), 480, '...');

        $lead->forceFill([
            'assigned_to' => null,
            'status' => LeadStatus::Unassigned,
            'assigned_at' => null,
            'sla_due_at' => null,
            'unassigned_reason' => $summary,
        ])->save();

        AssignmentEvent::create([
            'lead_id' => $lead->getKey(),
            'from_user_id' => $previous,
            'to_user_id' => null,
            'assignment_rule_id' => null,
            'actor_id' => $actor?->getKey(),
            'type' => AssignmentType::ReturnedToQueue,
            'strategy' => null,
            'reason' => $summary,
            'meta' => ['failures' => $failures],
        ]);

        return new AssignmentOutcome($lead->fresh(), null, null, $summary, $failures);
    }

    /**
     * @param  array<string, string>  $failures
     */
    private function summariseSkipped(array $failures): string
    {
        $parts = [];

        foreach ($failures as $rule => $why) {
            $parts[] = $rule.' ('.$why.')';
        }

        return implode('; ', $parts).'.';
    }

    /**
     * @param  array<string, string>  $failures
     */
    private function summarise(array $failures): string
    {
        $parts = [];

        foreach ($failures as $rule => $why) {
            $parts[] = $rule.': '.$why;
        }

        return 'No eligible rep. '.implode(' ', $parts);
    }

    private function explain(AssignmentRule $rule, SelectionResult $selection): string
    {
        return 'Rule "'.$rule->name.'" matched ('.$rule->conditionLabel().'). '.$selection->detail;
    }

    /**
     * @return Collection<int, AssignmentRule>
     */
    private function rules(): Collection
    {
        return AssignmentRule::query()
            ->active()
            ->ordered()
            ->with(['pool', 'fixedUser'])
            ->get();
    }

    /**
     * @return Collection<int, User>
     */
    private function candidatesFor(AssignmentRule $rule): Collection
    {
        $query = User::query()
            ->withCount([
                'assignments as daily_assignments_count' => fn (Builder $inner) => $inner->where('created_at', '>=', Carbon::now()->startOfDay()),
                'assignments as monthly_assignments_count' => fn (Builder $inner) => $inner->where('created_at', '>=', Carbon::now()->startOfMonth()),
            ])
            ->withMax('assignments as last_assignment_id', 'id');

        if ($rule->pool->isNotEmpty()) {
            $query->whereIn('id', $rule->pool->modelKeys());
        } elseif ($rule->strategy === RuleStrategy::Fixed && $rule->fixed_user_id !== null) {
            $query->whereKey($rule->fixed_user_id);
        } else {
            $query->where('role', UserRole::Rep->value);
        }

        return $query->get();
    }

    private function lockRep(int $id): User
    {
        /** @var User $rep */
        $rep = User::query()
            ->withCount([
                'assignments as daily_assignments_count' => fn (Builder $inner) => $inner->where('created_at', '>=', Carbon::now()->startOfDay()),
                'assignments as monthly_assignments_count' => fn (Builder $inner) => $inner->where('created_at', '>=', Carbon::now()->startOfMonth()),
            ])
            ->withMax('assignments as last_assignment_id', 'id')
            ->lockForUpdate()
            ->findOrFail($id);

        return $rep;
    }

    private function freshLocked(Lead $lead): Lead
    {
        /** @var Lead $fresh */
        $fresh = Lead::query()->whereKey($lead->getKey())->lockForUpdate()->firstOrFail();

        return $fresh;
    }
}
