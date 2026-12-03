<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class Settings
{
    public const SLA_MINUTES = 'sla_minutes';

    public const DEFAULT_DAILY_CAP = 'default_daily_cap';

    public const DEFAULT_MONTHLY_CAP = 'default_monthly_cap';

    /**
     * @var array<string, int>
     */
    public const DEFAULTS = [
        self::SLA_MINUTES => 60,
        self::DEFAULT_DAILY_CAP => 15,
        self::DEFAULT_MONTHLY_CAP => 200,
    ];

    /**
     * @return array<string, int>
     */
    public function all(): array
    {
        /** @var array<string, string|null> $stored */
        $stored = Cache::remember('settings.all', now()->addHour(), function (): array {
            return Setting::query()->pluck('value', 'key')->all();
        });

        $values = self::DEFAULTS;

        foreach (self::DEFAULTS as $key => $default) {
            if (array_key_exists($key, $stored) && $stored[$key] !== null && $stored[$key] !== '') {
                $values[$key] = (int) $stored[$key];
            }
        }

        return $values;
    }

    public function get(string $key): int
    {
        return $this->all()[$key] ?? self::DEFAULTS[$key];
    }

    public function slaMinutes(): int
    {
        return max(1, $this->get(self::SLA_MINUTES));
    }

    public function defaultDailyCap(): int
    {
        return max(1, $this->get(self::DEFAULT_DAILY_CAP));
    }

    public function defaultMonthlyCap(): int
    {
        return max(1, $this->get(self::DEFAULT_MONTHLY_CAP));
    }

    /**
     * @param  array<string, int|string|null>  $values
     */
    public function put(array $values): void
    {
        foreach ($values as $key => $value) {
            if (! array_key_exists($key, self::DEFAULTS)) {
                continue;
            }

            Setting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value === null ? null : (string) $value],
            );
        }

        Cache::forget('settings.all');
    }
}
