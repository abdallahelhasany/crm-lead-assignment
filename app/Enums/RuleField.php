<?php

namespace App\Enums;

enum RuleField: string
{
    case Region = 'region';
    case Source = 'source';
    case Product = 'product';
    case Any = 'any';

    public function label(): string
    {
        return match ($this) {
            self::Region => 'Region',
            self::Source => 'Source',
            self::Product => 'Product',
            self::Any => 'Any lead',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
