<?php

namespace App\Services\Assignment;

use App\Enums\RuleField;
use App\Enums\RuleOperator;
use App\Models\AssignmentRule;
use App\Models\Lead;
use Illuminate\Support\Str;

class RuleMatcher
{
    public function matches(AssignmentRule $rule, Lead $lead): bool
    {
        if ($rule->field === RuleField::Any) {
            return true;
        }

        $actual = $this->normalise($lead->getAttribute($rule->field->value));

        if ($actual === null) {
            return false;
        }

        $expected = $this->expectedValues($rule);

        if ($expected === []) {
            return false;
        }

        $hit = in_array($actual, $expected, true);

        return $rule->operator === RuleOperator::NotEquals ? ! $hit : $hit;
    }

    /**
     * @return list<string>
     */
    public function expectedValues(AssignmentRule $rule): array
    {
        $raw = (string) ($rule->value ?? '');

        $parts = preg_split('/\s*(?:,|\||;)\s*/', $raw) ?: [];

        $values = [];

        foreach ($parts as $part) {
            $normalised = $this->normalise($part);

            if ($normalised !== null) {
                $values[] = $normalised;
            }
        }

        return array_values(array_unique($values));
    }

    private function normalise(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $clean = preg_replace('/\s+/u', ' ', trim((string) $value)) ?? '';

        if ($clean === '') {
            return null;
        }

        return Str::lower($clean);
    }
}
