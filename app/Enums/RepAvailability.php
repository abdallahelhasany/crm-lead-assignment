<?php

namespace App\Enums;

enum RepAvailability: string
{
    case Available = 'available';
    case OnLeave = 'on_leave';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Available',
            self::OnLeave => 'On leave',
            self::Inactive => 'Inactive',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Available => 'ok',
            self::OnLeave => 'warn',
            self::Inactive => 'muted',
        };
    }

    public function acceptsLeads(): bool
    {
        return $this === self::Available;
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
