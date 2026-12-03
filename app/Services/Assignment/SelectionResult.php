<?php

namespace App\Services\Assignment;

use App\Models\User;

final class SelectionResult
{
    /**
     * @param  array<string, string>  $skipped  rep name => why they were skipped
     */
    public function __construct(
        public readonly ?User $user,
        public readonly string $detail,
        public readonly array $skipped = [],
    ) {}

    public static function failed(string $detail, array $skipped = []): self
    {
        return new self(null, $detail, $skipped);
    }

    public function succeeded(): bool
    {
        return $this->user !== null;
    }
}
