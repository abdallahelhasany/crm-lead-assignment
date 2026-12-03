<?php

namespace Tests\Feature;

use App\Enums\AssignmentType;
use App\Enums\LeadStatus;
use App\Enums\RepAvailability;
use App\Enums\RuleField;
use App\Models\AssignmentEvent;
use App\Models\Lead;
use App\Models\User;
use App\Services\SlaMonitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsAssignmentScenarios;
use Tests\TestCase;

class ManualReassignmentTest extends TestCase
{
    use BuildsAssignmentScenarios, RefreshDatabase;

    private User $admin;

    private User $sara;

    private User $omar;

    private Lead $lead;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        $this->admin = User::factory()->admin()->create(['name' => 'Abdallah Elhasany']);
        $this->sara = $this->rep('Sara Hassan');
        $this->omar = $this->rep('Omar Khaled');

        $this->rule(['name' => 'Catch all', 'priority' => 1, 'field' => RuleField::Any, 'value' => null], [$this->sara, $this->omar]);

        $this->lead = Lead::factory()->assignedTo($this->sara, now()->subMinutes(20))->create(['name' => 'Amira Selim']);
    }

    public function test_a_reassignment_without_a_reason_is_refused(): void
    {
        $this->actingAs($this->admin)->post(route('leads.reassign', $this->lead), [
            'user_id' => $this->omar->getKey(),
            'reason' => '',
        ])->assertSessionHasErrors('reason');

        $this->assertSame($this->sara->getKey(), $this->lead->refresh()->assigned_to);
        $this->assertSame(0, AssignmentEvent::query()->where('type', AssignmentType::Manual->value)->count());
    }

    public function test_a_reason_that_is_too_short_is_refused(): void
    {
        $this->actingAs($this->admin)->post(route('leads.reassign', $this->lead), [
            'user_id' => $this->omar->getKey(),
            'reason' => 'busy',
        ])->assertSessionHasErrors('reason');
    }

    public function test_a_reassignment_is_logged_with_who_did_it_and_why(): void
    {
        $reason = 'Client asked for a call after 6pm and Sara is on the early shift.';

        $this->actingAs($this->admin)
            ->post(route('leads.reassign', $this->lead), [
                'user_id' => $this->omar->getKey(),
                'reason' => $reason,
            ])
            ->assertRedirect(route('leads.show', $this->lead));

        $this->lead->refresh();

        $this->assertSame($this->omar->getKey(), $this->lead->assigned_to);
        $this->assertSame(LeadStatus::Assigned, $this->lead->status);

        $event = AssignmentEvent::query()->where('type', AssignmentType::Manual->value)->sole();

        $this->assertSame($this->sara->getKey(), $event->from_user_id);
        $this->assertSame($this->omar->getKey(), $event->to_user_id);
        $this->assertSame($this->admin->getKey(), $event->actor_id);
        $this->assertStringContainsString('early shift', $event->reason);
    }

    public function test_a_rep_at_their_cap_needs_the_override_flag(): void
    {
        $this->omar->forceFill(['daily_cap' => 1])->save();
        $this->priorAssignment($this->omar);

        $this->actingAs($this->admin)->post(route('leads.reassign', $this->lead), [
            'user_id' => $this->omar->getKey(),
            'reason' => 'Handing this to Omar because he knows the account.',
        ])->assertSessionHasErrors('user_id');

        $this->assertSame($this->sara->getKey(), $this->lead->refresh()->assigned_to);

        $this->actingAs($this->admin)->post(route('leads.reassign', $this->lead), [
            'user_id' => $this->omar->getKey(),
            'reason' => 'Handing this to Omar because he knows the account.',
            'override_cap' => '1',
        ])->assertRedirect(route('leads.show', $this->lead));

        $this->assertSame($this->omar->getKey(), $this->lead->refresh()->assigned_to);

        $event = AssignmentEvent::query()->where('type', AssignmentType::Manual->value)->sole();

        $this->assertTrue($event->meta['over_cap']);
        $this->assertStringContainsString('cap override', $event->reason);
    }

    public function test_a_rep_on_leave_cannot_be_chosen(): void
    {
        $hala = $this->rep('Hala Mostafa', ['availability' => RepAvailability::OnLeave]);

        $this->actingAs($this->admin)->post(route('leads.reassign', $this->lead), [
            'user_id' => $hala->getKey(),
            'reason' => 'Trying to hand this to Hala anyway.',
            'override_cap' => '1',
        ])->assertSessionHasErrors('user_id');

        $this->assertSame($this->sara->getKey(), $this->lead->refresh()->assigned_to);
    }

    public function test_a_rep_cannot_reassign_a_lead(): void
    {
        $this->actingAs($this->sara)->post(route('leads.reassign', $this->lead), [
            'user_id' => $this->omar->getKey(),
            'reason' => 'Trying to hand my own lead away.',
        ])->assertForbidden();
    }

    public function test_marking_first_contact_stops_the_sla_clock(): void
    {
        $this->actingAs($this->sara)
            ->post(route('leads.contact', $this->lead))
            ->assertRedirect();

        $this->lead->refresh();

        $this->assertNotNull($this->lead->first_contacted_at);
        $this->assertSame(LeadStatus::Contacted, $this->lead->status);

        $this->travel(3)->hours();

        app(SlaMonitor::class)->sweep();

        $this->assertNull($this->lead->refresh()->sla_breached_at);
    }

    public function test_closing_a_lead_keeps_the_note(): void
    {
        $this->actingAs($this->admin)->post(route('leads.close', $this->lead), [
            'status' => 'converted',
            'note' => 'Signed a six-month retainer.',
        ])->assertRedirect();

        $this->lead->refresh();

        $this->assertSame(LeadStatus::Converted, $this->lead->status);
        $this->assertSame('Signed a six-month retainer.', $this->lead->meta['closing_note']);
    }
}
