<?php

namespace App\Support;

use App\Models\Lead;
use App\Services\Assignment\AssignmentOutcome;

final class ImportReport
{
    /** @var list<Lead> */
    public array $created = [];

    /** @var list<array{row: int, message: string}> */
    public array $errors = [];

    public int $processed = 0;

    public int $assigned = 0;

    public int $queued = 0;

    public bool $truncated = false;

    public function record(int $row, AssignmentOutcome $outcome): void
    {
        $this->processed++;
        $this->created[] = $outcome->lead;

        if ($outcome->assigned()) {
            $this->assigned++;
        } else {
            $this->queued++;
        }
    }

    public function fail(int $row, string $message): void
    {
        $this->processed++;
        $this->errors[] = ['row' => $row, 'message' => $message];
    }

    public function failedCount(): int
    {
        return count($this->errors);
    }

    public function summary(): string
    {
        $parts = [
            $this->processed.' row'.($this->processed === 1 ? '' : 's').' read',
            count($this->created).' imported',
            $this->assigned.' assigned',
            $this->queued.' waiting',
            $this->failedCount().' rejected',
        ];

        return implode(', ', $parts).'.';
    }
}
