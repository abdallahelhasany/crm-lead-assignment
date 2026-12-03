<?php

namespace Tests\Feature;

use App\Enums\AssignmentType;
use App\Enums\LeadStatus;
use App\Enums\RuleField;
use App\Models\Lead;
use App\Models\User;
use App\Notifications\LeadSlaBreached;
use App\Services\SlaMonitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsAssignmentScenarios;
use Tests\TestCase;

class SlaTest extends TestCase
{
    use BuildsAssignmentScenarios, RefreshDatabase;

    public function test_a_lead_past_its_sla_is_escalated_and_reassigned(): void
    {
        Notification::fake();

        $sara = $this->rep('Sara Hassan');
        $omar = $this->rep('Omar Khaled');

        $this->rule(['name' => 'Catch all', 'priority' => 1, 'field' => RuleField::Any, 'value' => null], [$sara, $omar]);

        $lead = Lead::factory()->assignedTo($sara, now()->subHours(2))->create(['name' => 'Amira Selim']);

        $result = app(SlaMonitor::class)->sweep();

        $lead->refresh();

        $this->assertSame(1, $result->breached);
        $this->assertSame(1, $result->reassigned());
        $this->assertSame(1, $lead->escalation_level);
        $this->assertNotNull($lead->sla_breached_at);
        $this->assertSame($omar->getKey(), $lead->assigned_to);
        $this->assertSame(LeadStatus::Assigned, $lead->status);

        $this->assertDatabaseHas('assignment_events', [
            'lead_id' => $lead->getKey(),
            'from_user_id' => $sara->getKey(),
            'to_user_id' => $omar->getKey(),
            'type' => AssignmentType::SlaEscalation->value,
        ]);
    }

    public function test_the_previous_owner_never_gets_the_lead_back(): void
    {
        Notification::fake();

        $sara = $this->rep('Sara Hassan');

        $this->rule(['name' => 'Catch all', 'priority' => 1, 'field' => RuleField::Any, 'value' => null], [$sara]);

        $lead = Lead::factory()->assignedTo($sara, now()->subHours(2))->create();

        app(SlaMonitor::class)->sweep();

        $lead->refresh();

        $this->assertNull($lead->assigned_to);
        $this->assertSame(LeadStatus::Unassigned, $lead->status);
        $this->assertSame(1, $lead->escalation_level);
        $this->assertStringContainsString('SLA breached', (string) $lead->unassigned_reason);
        $this->assertNull($lead->sla_due_at);
    }

    public function test_a_contacted_lead_is_left_alone(): void
    {
        Notification::fake();

        $sara = $this->rep('Sara Hassan');

        $this->rule(['name' => 'Catch all', 'priority' => 1, 'field' => RuleField::Any, 'value' => null], [$sara]);

        $lead = Lead::factory()
            ->assignedTo($sara, now()->subHours(3))
            ->contacted(now()->subHours(2))
            ->create();

        $result = app(SlaMonitor::class)->sweep();

        $lead->refresh();

        $this->assertSame(0, $result->breached);
        $this->assertSame(0, $lead->escalation_level);
        $this->assertSame($sara->getKey(), $lead->assigned_to);
        $this->assertSame(LeadStatus::Contacted, $lead->status);
    }

    public function test_a_lead_inside_its_window_is_left_alone(): void
    {
        Notification::fake();

        $sara = $this->rep('Sara Hassan');

        $this->rule(['name' => 'Catch all', 'priority' => 1, 'field' => RuleField::Any, 'value' => null], [$sara]);

        $lead = Lead::factory()->assignedTo($sara, now()->subMinutes(5))->create();

        $result = app(SlaMonitor::class)->sweep();

        $this->assertSame(0, $result->breached);
        $this->assertNull($lead->refresh()->sla_breached_at);
    }

    public function test_the_same_lead_is_not_escalated_twice(): void
    {
        Notification::fake();

        $sara = $this->rep('Sara Hassan');
        $omar = $this->rep('Omar Khaled');

        $this->rule(['name' => 'Catch all', 'priority' => 1, 'field' => RuleField::Any, 'value' => null], [$sara, $omar]);

        $lead = Lead::factory()->assignedTo($sara, now()->subHours(2))->create();

        $monitor = app(SlaMonitor::class);

        $monitor->sweep();
        $second = $monitor->sweep();

        $this->assertSame(0, $second->breached);
        $this->assertSame(1, $lead->refresh()->escalation_level);
    }

    public function test_managers_and_admins_hear_about_a_breach_but_reps_do_not(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $manager = User::factory()->manager()->create();
        $sara = $this->rep('Sara Hassan');
        $omar = $this->rep('Omar Khaled');

        $this->rule(['name' => 'Catch all', 'priority' => 1, 'field' => RuleField::Any, 'value' => null], [$sara, $omar]);

        Lead::factory()->assignedTo($sara, now()->subHours(2))->create();

        app(SlaMonitor::class)->sweep();

        Notification::assertSentTo($admin, LeadSlaBreached::class);
        Notification::assertSentTo($manager, LeadSlaBreached::class);
        Notification::assertNotSentTo($sara, LeadSlaBreached::class);
    }

    public function test_the_scheduled_command_runs_the_sweep(): void
    {
        Notification::fake();

        $sara = $this->rep('Sara Hassan');
        $omar = $this->rep('Omar Khaled');

        $this->rule(['name' => 'Catch all', 'priority' => 1, 'field' => RuleField::Any, 'value' => null], [$sara, $omar]);

        $lead = Lead::factory()->assignedTo($sara, now()->subHours(2))->create();

        $this->artisan('leads:check-sla')
            ->expectsOutputToContain('SLA sweep finished')
            ->assertSuccessful();

        $this->assertSame($omar->getKey(), $lead->refresh()->assigned_to);
    }
}
