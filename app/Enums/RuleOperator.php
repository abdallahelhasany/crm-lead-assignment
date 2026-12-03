<?php

namespace App\Enums;

enum RuleOperator: string
{
    case Equals = 'equals';
    case In = 'in';
    case NotEquals = 'not_equals';

    public function label(): string
    {
        return match ($this) {
            self::Equals => 'equals',
            self::In => 'is one of',
            self::NotEquals => 'is not one of',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
