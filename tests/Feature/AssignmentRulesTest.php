<?php

namespace Tests\Feature;

use App\Enums\AssignmentType;
use App\Enums\LeadStatus;
use App\Enums\RepAvailability;
use App\Enums\RuleField;
use App\Enums\RuleOperator;
use App\Enums\RuleStrategy;
use App\Models\AssignmentEvent;
use App\Models\Lead;
use App\Services\Assignment\AssignmentEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsAssignmentScenarios;
use Tests\TestCase;

class AssignmentRulesTest extends TestCase
{
    use BuildsAssignmentScenarios, RefreshDatabase;

    public function test_a_matching_region_rule_beats_a_later_catch_all(): void
    {
        $sara = $this->rep('Sara Hassan');
        $omar = $this->rep('Omar Khaled');
        $nour = $this->rep('Nour Adel');

        $cairo = $this->rule([
            'name' => 'Cairo desk',
            'priority' => 1,
            'field' => RuleField::Region,
            'operator' => RuleOperator::In,
            'value' => 'cairo, giza',
            'strategy' => RuleStrategy::RoundRobin,
        ], [$sara, $omar]);

        $this->rule([
            'name' => 'Catch all',
            'priority' => 2,
            'field' => RuleField::Any,
            'value' => null,
            'strategy' => RuleStrategy::LeastLoaded,
        ], [$nour]);

        $lead = $this->lead(['region' => 'cairo']);

        $outcome = app(AssignmentEngine::class)->assign($lead);

        $this->assertTrue($outcome->assigned());
        $this->assertSame($cairo->getKey(), $outcome->rule?->getKey());
        $this->assertContains($outcome->assignee?->getKey(), [$sara->getKey(), $omar->getKey()]);
        $this->assertSame(LeadStatus::Assigned, $outcome->lead->status);
        $this->assertNotNull($outcome->lead->sla_due_at);

        $this->assertDatabaseHas('assignment_events', [
            'lead_id' => $lead->getKey(),
            'to_user_id' => $outcome->assignee?->getKey(),
            'assignment_rule_id' => $cairo->getKey(),
            'type' => AssignmentType::Auto->value,
        ]);
    }

    public function test_rules_run_in_priority_order_not_creation_order(): void
    {
        $sara = $this->rep('Sara Hassan');
        $omar = $this->rep('Omar Khaled');

        $this->rule([
            'name' => 'Written first, runs last',
            'priority' => 9,
            'field' => RuleField::Any,
            'value' => null,
        ], [$sara]);

        $early = $this->rule([
            'name' => 'Written second, runs first',
            'priority' => 1,
            'field' => RuleField::Region,
            'value' => 'cairo',
        ], [$omar]);

        $outcome = app(AssignmentEngine::class)->assign($this->lead(['region' => 'cairo']));

        $this->assertSame($omar->getKey(), $outcome->assignee?->getKey());
        $this->assertSame($early->getKey(), $outcome->rule?->getKey());
    }

    public function test_a_rule_whose_reps_are_all_unavailable_falls_through_to_the_next_rule(): void
    {
        $hala = $this->rep('Hala Mostafa', ['availability' => RepAvailability::OnLeave]);
        $omar = $this->rep('Omar Khaled');

        $this->rule([
            'name' => 'Delta desk',
            'priority' => 1,
            'field' => RuleField::Region,
            'value' => 'delta',
        ], [$hala]);

        $fallback = $this->rule([
            'name' => 'Catch all',
            'priority' => 2,
            'field' => RuleField::Any,
            'value' => null,
        ], [$omar]);

        $outcome = app(AssignmentEngine::class)->assign($this->lead(['region' => 'delta']));

        $this->assertSame($omar->getKey(), $outcome->assignee?->getKey());
        $this->assertSame($fallback->getKey(), $outcome->rule?->getKey());
        $this->assertStringContainsString('Delta desk', $outcome->reason);
        $this->assertStringContainsString('Hala Mostafa', $outcome->reason);
    }

    public function test_an_inactive_rule_is_ignored(): void
    {
        $sara = $this->rep('Sara Hassan');
        $omar = $this->rep('Omar Khaled');

        $this->rule([
            'name' => 'Paused rule',
            'priority' => 1,
            'is_active' => false,
            'field' => RuleField::Region,
            'value' => 'cairo',
        ], [$sara]);

        $active = $this->rule([
            'name' => 'Live rule',
            'priority' => 2,
            'field' => RuleField::Any,
            'value' => null,
        ], [$omar]);

        $outcome = app(AssignmentEngine::class)->assign($this->lead(['region' => 'cairo']));

        $this->assertSame($omar->getKey(), $outcome->assignee?->getKey());
        $this->assertSame($active->getKey(), $outcome->rule?->getKey());
    }

    public function test_a_lead_that_matches_no_rule_waits_in_the_queue(): void
    {
        $sara = $this->rep('Sara Hassan');

        $this->rule([
            'name' => 'Cairo desk',
            'priority' => 1,
            'field' => RuleField::Region,
            'value' => 'cairo',
        ], [$sara]);

        $lead = $this->lead(['region' => 'alexandria']);

        $outcome = app(AssignmentEngine::class)->assign($lead);

        $this->assertTrue($outcome->queued());
        $this->assertNull($outcome->lead->assigned_to);
        $this->assertSame(LeadStatus::Unassigned, $outcome->lead->status);
        $this->assertStringContainsString('no active rule matched', $outcome->lead->unassigned_reason);
        $this->assertDatabaseHas('assignment_events', [
            'lead_id' => $lead->getKey(),
            'to_user_id' => null,
            'type' => AssignmentType::ReturnedToQueue->value,
        ]);
    }

    public function test_matching_ignores_case_and_extra_spaces(): void
    {
        $sara = $this->rep('Sara Hassan');

        $this->rule([
            'name' => 'Cairo desk',
            'priority' => 1,
            'field' => RuleField::Region,
            'operator' => RuleOperator::In,
            'value' => 'Cairo ,   GIZA',
        ], [$sara]);

        $outcome = app(AssignmentEngine::class)->assign($this->lead(['region' => '  cairo ']));

        $this->assertSame($sara->getKey(), $outcome->assignee?->getKey());
    }

    public function test_a_rule_can_target_the_source_or_the_product(): void
    {
        $sara = $this->rep('Sara Hassan');
        $omar = $this->rep('Omar Khaled');

        $this->rule([
            'name' => 'Partner leads',
            'priority' => 1,
            'field' => RuleField::Source,
            'operator' => RuleOperator::In,
            'value' => 'partner, referral',
        ], [$omar]);

        $this->rule([
            'name' => 'ERP leads',
            'priority' => 2,
            'field' => RuleField::Product,
            'value' => 'erp',
        ], [$sara]);

        $engine = app(AssignmentEngine::class);

        $partnerLead = $engine->assign($this->lead(['source' => 'partner', 'product' => 'crm']));
        $this->assertSame($omar->getKey(), $partnerLead->assignee?->getKey());

        $erpLead = $engine->assign($this->lead(['source' => 'website', 'product' => 'erp']));
        $this->assertSame($sara->getKey(), $erpLead->assignee?->getKey());
    }

    public function test_the_fixed_strategy_uses_the_chosen_rep_and_is_skipped_when_they_are_away(): void
    {
        $sara = $this->rep('Sara Hassan');
        $omar = $this->rep('Omar Khaled');

        $this->rule([
            'name' => 'Enterprise desk',
            'priority' => 1,
            'field' => RuleField::Product,
            'value' => 'erp',
            'strategy' => RuleStrategy::Fixed,
            'fixed_user_id' => $sara->getKey(),
        ]);

        $fallback = $this->rule([
            'name' => 'Catch all',
            'priority' => 2,
            'field' => RuleField::Any,
            'value' => null,
        ], [$omar]);

        $engine = app(AssignmentEngine::class);

        $first = $engine->assign($this->lead(['product' => 'erp']));
        $this->assertSame($sara->getKey(), $first->assignee?->getKey());

        $sara->forceFill(['availability' => RepAvailability::OnLeave])->save();

        $second = $engine->assign($this->lead(['product' => 'erp']));
        $this->assertSame($omar->getKey(), $second->assignee?->getKey());
        $this->assertSame($fallback->getKey(), $second->rule?->getKey());
    }

    public function test_an_already_assigned_lead_is_not_routed_twice(): void
    {
        $sara = $this->rep('Sara Hassan');

        $this->rule(['name' => 'Catch all', 'priority' => 1, 'field' => RuleField::Any, 'value' => null], [$sara]);

        $lead = $this->lead(['region' => 'cairo', 'status' => LeadStatus::Assigned, 'assigned_to' => $sara->getKey()]);

        $outcome = app(AssignmentEngine::class)->assign($lead);

        $this->assertTrue($outcome->assigned());
        $this->assertSame(0, AssignmentEvent::query()->where('lead_id', $lead->getKey())->count());
        $this->assertSame(0, Lead::query()->where('status', LeadStatus::Unassigned->value)->count());
    }
}
