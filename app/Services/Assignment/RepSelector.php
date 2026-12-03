<?php

namespace App\Services\Assignment;

use App\Enums\RuleStrategy;
use App\Models\AssignmentRule;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Support\Collection;

class RepSelector
{
    public function __construct(private readonly EligibilityChecker $eligibility) {}

    /**
     * @param  Collection<int, User>  $candidates
     * @param  list<int>  $excludedIds
     */
    public function select(AssignmentRule $rule, Collection $candidates, Lead $lead, array $excludedIds = []): SelectionResult
    {
        $excludedIds = array_map('intval', $excludedIds);

        $considered = $candidates
            ->reject(fn (User $rep) => in_array((int) $rep->getKey(), $excludedIds, true))
            ->values();

        if ($considered->isEmpty()) {
            return SelectionResult::failed($excludedIds === []
                ? 'the rule has no reps to choose from.'
                : 'every rep in this rule was already ruled out.');
        }

        if ($rule->strategy === RuleStrategy::Fixed) {
            return $this->selectFixed($rule, $considered);
        }

        $skipped = [];
        $eligible = [];

        foreach ($considered as $rep) {
            $blocked = $this->eligibility->reason($rep);

            if ($blocked === null) {
                $eligible[] = $rep;
            } else {
                $skipped[$rep->name] = $blocked;
            }
        }

        if ($eligible === []) {
            return SelectionResult::failed($this->describeSkips($considered->count(), $skipped), $skipped);
        }

        $sorted = $rule->strategy === RuleStrategy::LeastLoaded
            ? $this->sortByLoad($eligible)
            : $this->sortByLeastRecentAssignment($eligible);

        $picked = $sorted[0];

        return new SelectionResult($picked, $this->describePick($rule->strategy, $picked, count($eligible), $skipped), $skipped);
    }

    /**
     * @param  Collection<int, User>  $considered
     */
    private function selectFixed(AssignmentRule $rule, Collection $considered): SelectionResult
    {
        $picked = $considered->firstWhere('id', $rule->fixed_user_id);

        if ($picked === null) {
            return SelectionResult::failed('the fixed rep of this rule is not among its reps.');
        }

        $blocked = $this->eligibility->reason($picked);

        if ($blocked !== null) {
            return SelectionResult::failed($picked->name.' is '.$blocked.'.', [$picked->name => $blocked]);
        }

        return new SelectionResult($picked, 'Fixed rep '.$picked->name.' took the lead.', []);
    }

    /**
     * @param  list<User>  $eligible
     * @return list<User>
     */
    private function sortByLeastRecentAssignment(array $eligible): array
    {
        usort($eligible, function (User $a, User $b): int {
            // The id of a rep's newest assignment event is monotonic, so two
            // reps assigned in the same second still take strict turns.
            return [
                (int) ($a->last_assignment_id ?? 0),
                (int) $a->getKey(),
            ] <=> [
                (int) ($b->last_assignment_id ?? 0),
                (int) $b->getKey(),
            ];
        });

        return $eligible;
    }

    /**
     * @param  list<User>  $eligible
     * @return list<User>
     */
    private function sortByLoad(array $eligible): array
    {
        usort($eligible, function (User $a, User $b): int {
            return [
                $this->eligibility->monthlyCount($a),
                $this->eligibility->dailyCount($a),
                (int) ($a->last_assignment_id ?? 0),
                (int) $a->getKey(),
            ] <=> [
                $this->eligibility->monthlyCount($b),
                $this->eligibility->dailyCount($b),
                (int) ($b->last_assignment_id ?? 0),
                (int) $b->getKey(),
            ];
        });

        return $eligible;
    }

    private function describePick(RuleStrategy $strategy, User $picked, int $eligibleCount, array $skipped): string
    {
        $why = $strategy === RuleStrategy::LeastLoaded
            ? 'fewest assignments this month ('.$this->eligibility->monthlyCount($picked).' this month, '.$this->eligibility->dailyCount($picked).' today)'
            : 'longest without a lead';

        $sentence = $strategy->label().' across '.$eligibleCount.' eligible rep'.($eligibleCount === 1 ? '' : 's')
            .' picked '.$picked->name.' ('.$why.')';

        if ($skipped !== []) {
            $sentence .= '; skipped '.$this->skippedPhrase($skipped);
        }

        return $sentence.'.';
    }

    private function describeSkips(int $total, array $skipped): string
    {
        return 'no eligible rep among '.$total.' ('.$this->skippedPhrase($skipped).').';
    }

    private function skippedPhrase(array $skipped): string
    {
        $parts = [];

        foreach ($skipped as $name => $reason) {
            $parts[] = $name.' '.$reason;
        }

        return implode(', ', $parts);
    }
}
