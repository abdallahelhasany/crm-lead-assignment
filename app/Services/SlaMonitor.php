<?php

namespace App\Services;

use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Models\Lead;
use App\Models\User;
use App\Notifications\LeadSlaBreached;
use App\Services\Assignment\AssignmentEngine;
use App\Support\SlaSweepResult;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

class SlaMonitor
{
    public function __construct(private readonly AssignmentEngine $engine) {}

    public function sweep(?Carbon $at = null): SlaSweepResult
    {
        $at ??= Carbon::now();

        $overdue = Lead::query()
            ->whereNotNull('assigned_to')
            ->whereNull('first_contacted_at')
            ->whereNull('sla_breached_at')
            ->whereNotNull('sla_due_at')
            ->where('sla_due_at', '<=', $at)
            ->whereIn('status', [LeadStatus::Assigned->value, LeadStatus::Contacted->value])
            ->orderBy('sla_due_at')
            ->get();

        $result = new SlaSweepResult($overdue->count());

        foreach ($overdue as $lead) {
            $outcome = $this->engine->reassignForSla($lead);
            $result->record($outcome->lead, $outcome->assigned());

            $this->notifyManagers($outcome->lead->fresh(['assignee']));
        }

        return $result;
    }

    private function notifyManagers(Lead $lead): void
    {
        $managers = User::query()
            ->whereIn('role', [UserRole::Admin->value, UserRole::Manager->value])
            ->get();

        if ($managers->isEmpty()) {
            return;
        }

        Notification::send($managers, new LeadSlaBreached($lead));
    }
}
