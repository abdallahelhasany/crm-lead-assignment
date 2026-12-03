<?php

namespace App\Enums;

enum LeadStatus: string
{
    case Unassigned = 'unassigned';
    case Assigned = 'assigned';
    case Contacted = 'contacted';
    case Converted = 'converted';
    case Lost = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::Unassigned => 'Waiting',
            self::Assigned => 'Assigned',
            self::Contacted => 'Contacted',
            self::Converted => 'Converted',
            self::Lost => 'Lost',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Unassigned => 'warn',
            self::Assigned => 'brand',
            self::Contacted => 'sky',
            self::Converted => 'ok',
            self::Lost => 'muted',
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::Assigned, self::Contacted], true);
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
