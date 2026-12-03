<?php

namespace App\Enums;

enum RuleStrategy: string
{
    case RoundRobin = 'round_robin';
    case LeastLoaded = 'least_loaded';
    case Fixed = 'fixed';

    public function label(): string
    {
        return match ($this) {
            self::RoundRobin => 'Round robin',
            self::LeastLoaded => 'Least loaded',
            self::Fixed => 'One fixed rep',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::RoundRobin => 'Takes turns: the rep who has gone longest without a lead gets the next one.',
            self::LeastLoaded => 'The rep with the fewest assignments this month gets the lead, then the fewest today.',
            self::Fixed => 'Always the rep chosen below. Skipped when that rep is unavailable or at capacity.',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
