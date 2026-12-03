<?php

namespace App\Services\Assignment;

use App\Models\AssignmentEvent;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Answers one question: can this rep take a lead right now, and if not, why?
 */
class EligibilityChecker
{
    public function reason(User $rep, ?Carbon $at = null): ?string
    {
        $at ??= Carbon::now();

        if (! $rep->acceptsLeads()) {
            return $rep->availability->label();
        }

        $daily = $this->dailyCount($rep, $at);

        if ($rep->daily_cap !== null && $daily >= $rep->daily_cap) {
            return 'at the daily cap ('.$daily.'/'.$rep->daily_cap.')';
        }

        $monthly = $this->monthlyCount($rep, $at);

        if ($rep->monthly_cap !== null && $monthly >= $rep->monthly_cap) {
            return 'at the monthly cap ('.$monthly.'/'.$rep->monthly_cap.')';
        }

        return null;
    }

    public function dailyCount(User $rep, ?Carbon $at = null): int
    {
        $at ??= Carbon::now();

        if (isset($rep->daily_assignments_count)) {
            return (int) $rep->daily_assignments_count;
        }

        return $this->countSince($rep, $at->copy()->startOfDay());
    }

    public function monthlyCount(User $rep, ?Carbon $at = null): int
    {
        $at ??= Carbon::now();

        if (isset($rep->monthly_assignments_count)) {
            return (int) $rep->monthly_assignments_count;
        }

        return $this->countSince($rep, $at->copy()->startOfMonth());
    }

    private function countSince(User $rep, Carbon $from): int
    {
        return AssignmentEvent::query()
            ->where('to_user_id', $rep->getKey())
            ->where('created_at', '>=', $from)
            ->count();
    }
}
