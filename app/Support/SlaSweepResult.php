<?php

namespace App\Support;

use App\Models\Lead;

final class SlaSweepResult
{
    /** @var list<int> */
    public array $reassignedIds = [];

    /** @var list<int> */
    public array $queuedIds = [];

    public function __construct(public readonly int $breached) {}

    public function record(Lead $lead, bool $assigned): void
    {
        if ($assigned) {
            $this->reassignedIds[] = (int) $lead->getKey();
        } else {
            $this->queuedIds[] = (int) $lead->getKey();
        }
    }

    public function reassigned(): int
    {
        return count($this->reassignedIds);
    }

    public function queued(): int
    {
        return count($this->queuedIds);
    }

    public function summary(): string
    {
        return $this->breached.' breached, '.$this->reassigned().' reassigned, '.$this->queued().' moved to the waiting queue.';
    }
}
