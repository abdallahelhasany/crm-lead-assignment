<?php

namespace App\Services\Assignment;

use App\Models\AssignmentRule;
use App\Models\Lead;
use App\Models\User;

final class AssignmentOutcome
{
    /**
     * @param  array<string, string>  $failures  rule name => why it could not place the lead
     */
    public function __construct(
        public readonly Lead $lead,
        public readonly ?User $assignee,
        public readonly ?AssignmentRule $rule,
        public readonly string $reason,
        public readonly array $failures = [],
    ) {}

    public function assigned(): bool
    {
        return $this->assignee !== null;
    }

    public function queued(): bool
    {
        return $this->assignee === null;
    }
}
