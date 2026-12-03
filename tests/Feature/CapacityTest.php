<?php

namespace Tests\Feature;

use App\Enums\LeadStatus;
use App\Enums\RepAvailability;
use App\Enums\RuleField;
use App\Enums\RuleStrategy;
use App\Models\AssignmentEvent;
use App\Models\Lead;
use App\Services\Assignment\AssignmentEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\BuildsAssignmentScenarios;
use Tests\TestCase;

class CapacityTest extends TestCase
{
    use BuildsAssignmentScenarios, RefreshDatabase;

    public function test_a_rep_at_the_daily_cap_is_skipped(): void
    {
        $sara = $this->rep('Sara Hassan', ['daily_cap' => 1, 'monthly_cap' => 50]);
        $omar = $this->rep('Omar Khaled', ['daily_cap' => 5, 'monthly_cap' => 50]);

        $this->rule(['name' => 'Catch all', 'priority' => 1, 'field' => RuleField::Any, 'value' => null], [$sara, $omar]);

        $engine = app(AssignmentEngine::class);

        $first = $engine->assign($this->lead());
        $second = $engine->assign($this->lead());

        $this->assertSame($sara->getKey(), $first->assignee?->getKey());
        $this->assertSame($omar->getKey(), $second->assignee?->getKey());
        $this->assertStringContainsString('daily cap', $second->reason);
        $this->assertStringContainsString('Sara Hassan', $second->reason);
    }

    public function test_all_reps_at_the_daily_cap_send_the_lead_to_the_queue(): void
    {
        $sara = $this->rep('Sara Hassan', ['daily_cap' => 1, 'monthly_cap' => 50]);
        $omar = $this->rep('Omar Khaled', ['daily_cap' => 1, 'monthly_cap' => 50]);

        $this->rule(['name' => 'Catch all', 'priority' => 1, 'field' => RuleField::Any, 'value' => null], [$sara, $omar]);

        $engine = app(AssignmentEngine::class);

        $engine->assign($this->lead());
        $engine->assign($this->lead());

        $third = $engine->assign($this->lead());

        $this->assertTrue($third->queued());
        $this->assertNull($third->lead->assigned_to);
        $this->assertSame(LeadStatus::Unassigned, $third->lead->status);
        $this->assertStringContainsString('daily cap', (string) $third->lead->unassigned_reason);
        $this->assertSame(2, AssignmentEvent::query()->whereNotNull('to_user_id')->count());
    }

    public function test_a_rep_at_the_monthly_cap_is_skipped(): void
    {
        // Pin the clock mid-month so "earlier this month" is never last month.
        Carbon::setTestNow(Carbon::parse('2026-12-15 10:00:00'));

        try {
            $sara = $this->rep('Sara Hassan', ['daily_cap' => null, 'monthly_cap' => 1]);

            $this->priorAssignment($sara, Carbon::parse('2026-12-04 09:00:00'));

            $this->rule(['name' => 'Catch all', 'priority' => 1, 'field' => RuleField::Any, 'value' => null], [$sara]);

            $outcome = app(AssignmentEngine::class)->assign($this->lead());

            $this->assertTrue($outcome->queued());
            $this->assertStringContainsString('monthly cap', (string) $outcome->lead->unassigned_reason);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_a_rep_on_leave_is_never_assigned(): void
    {
        $hala = $this->rep('Hala Mostafa', ['availability' => RepAvailability::OnLeave]);

        $this->rule(['name' => 'Catch all', 'priority' => 1, 'field' => RuleField::Any, 'value' => null], [$hala]);

        $outcome = app(AssignmentEngine::class)->assign($this->lead());

        $this->assertTrue($outcome->queued());
        $this->assertStringContainsString('On leave', (string) $outcome->lead->unassigned_reason);
        $this->assertSame(0, AssignmentEvent::query()->whereNotNull('to_user_id')->count());
    }

    public function test_an_inactive_rep_is_never_assigned(): void
    {
        $hala = $this->rep('Hala Mostafa', ['availability' => RepAvailability::Inactive]);

        $this->rule(['name' => 'Catch all', 'priority' => 1, 'field' => RuleField::Any, 'value' => null], [$hala]);

        $outcome = app(AssignmentEngine::class)->assign($this->lead());

        $this->assertTrue($outcome->queued());
        $this->assertStringContainsString('Inactive', (string) $outcome->lead->unassigned_reason);
    }

    public function test_round_robin_gives_every_rep_the_same_number_of_leads(): void
    {
        $sara = $this->rep('Sara Hassan');
        $omar = $this->rep('Omar Khaled');
        $nour = $this->rep('Nour Adel');

        $this->rule([
            'name' => 'Catch all',
            'priority' => 1,
            'field' => RuleField::Any,
            'value' => null,
            'strategy' => RuleStrategy::RoundRobin,
        ], [$sara, $omar, $nour]);

        $engine = app(AssignmentEngine::class);

        $assigned = [];

        for ($i = 0; $i < 6; $i++) {
            $assigned[] = $engine->assign($this->lead())->assignee?->getKey();
        }

        $counts = array_count_values($assigned);

        $this->assertSame(2, $counts[$sara->getKey()]);
        $this->assertSame(2, $counts[$omar->getKey()]);
        $this->assertSame(2, $counts[$nour->getKey()]);
        $this->assertSame([$sara->getKey(), $omar->getKey(), $nour->getKey()], array_slice($assigned, 0, 3));
    }

    public function test_least_loaded_picks_the_rep_with_the_fewest_assignments_this_month(): void
    {
        $sara = $this->rep('Sara Hassan');
        $omar = $this->rep('Omar Khaled');
        $nour = $this->rep('Nour Adel');

        $this->priorAssignment($sara, now()->subDays(4));
        $this->priorAssignment($sara, now()->subDays(3));
        $this->priorAssignment($omar, now()->subDays(2));

        $this->rule([
            'name' => 'Catch all',
            'priority' => 1,
            'field' => RuleField::Any,
            'value' => null,
            'strategy' => RuleStrategy::LeastLoaded,
        ], [$sara, $omar, $nour]);

        $outcome = app(AssignmentEngine::class)->assign($this->lead());

        $this->assertSame($nour->getKey(), $outcome->assignee?->getKey());
        $this->assertStringContainsString('Least loaded', $outcome->reason);
    }

    public function test_caps_count_assignments_made_today_only(): void
    {
        $sara = $this->rep('Sara Hassan', ['daily_cap' => 1, 'monthly_cap' => 50]);

        $this->priorAssignment($sara, now()->subDay()->startOfDay());

        $this->rule(['name' => 'Catch all', 'priority' => 1, 'field' => RuleField::Any, 'value' => null], [$sara]);

        $outcome = app(AssignmentEngine::class)->assign($this->lead());

        $this->assertSame($sara->getKey(), $outcome->assignee?->getKey());
        $this->assertSame(LeadStatus::Assigned, $outcome->lead->status);
    }

    public function test_a_rep_with_no_caps_is_never_blocked(): void
    {
        $sara = $this->rep('Sara Hassan', ['daily_cap' => null, 'monthly_cap' => null]);

        $this->rule(['name' => 'Catch all', 'priority' => 1, 'field' => RuleField::Any, 'value' => null], [$sara]);

        $engine = app(AssignmentEngine::class);

        for ($i = 0; $i < 8; $i++) {
            $outcome = $engine->assign($this->lead());
            $this->assertSame($sara->getKey(), $outcome->assignee?->getKey());
        }

        $this->assertSame(8, Lead::query()->where('assigned_to', $sara->getKey())->count());
    }
}
