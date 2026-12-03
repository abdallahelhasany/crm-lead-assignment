<?php

namespace Tests\Feature;

use App\Enums\LeadStatus;
use App\Enums\RepAvailability;
use App\Enums\RuleField;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsAssignmentScenarios;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use BuildsAssignmentScenarios, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    public function test_the_dashboard_renders_for_every_role(): void
    {
        $admin = User::factory()->admin()->create();
        $manager = User::factory()->manager()->create();
        $rep = $this->rep('Sara Hassan');

        $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('Abdallah Elhasany');
        $this->actingAs($manager)->get(route('dashboard'))->assertOk();
        $this->actingAs($rep)->get(route('dashboard'))->assertOk();
    }

    public function test_every_admin_page_renders(): void
    {
        $admin = User::factory()->admin()->create();
        $sara = $this->rep('Sara Hassan');

        $rule = $this->rule(['name' => 'Catch all', 'priority' => 1, 'field' => RuleField::Any, 'value' => null], [$sara]);
        $lead = Lead::factory()->assignedTo($sara)->create(['name' => 'Amira Selim']);

        $pages = [
            route('leads.index'),
            route('leads.show', $lead),
            route('queue.index'),
            route('team.index'),
            route('rules.index'),
            route('rules.create'),
            route('rules.edit', $rule),
            route('imports.create'),
            route('settings.edit'),
            route('reps.create'),
            route('reps.edit', $sara),
        ];

        foreach ($pages as $page) {
            $this->actingAs($admin)->get($page)->assertOk();
        }
    }

    public function test_the_footer_credit_and_wordmark_are_on_every_page(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('team.index'));

        $response->assertOk();
        $response->assertSee('Abdallah Elhasany');
        $response->assertSee('عبدالله الحسني', false);
    }

    public function test_a_rep_only_sees_their_own_leads(): void
    {
        $sara = $this->rep('Sara Hassan');
        $omar = $this->rep('Omar Khaled');

        Lead::factory()->assignedTo($sara)->create(['name' => 'Sara Lead']);
        Lead::factory()->assignedTo($omar)->create(['name' => 'Omar Lead']);

        $this->actingAs($sara)
            ->get(route('leads.index'))
            ->assertOk()
            ->assertSee('Sara Lead')
            ->assertDontSee('Omar Lead');
    }

    public function test_a_rep_cannot_open_another_reps_lead(): void
    {
        $sara = $this->rep('Sara Hassan');
        $omar = $this->rep('Omar Khaled');

        $lead = Lead::factory()->assignedTo($omar)->create(['name' => 'Omar Lead']);

        $this->actingAs($sara)->get(route('leads.show', $lead))->assertForbidden();
    }

    public function test_only_admins_reach_settings_and_rep_management(): void
    {
        $admin = User::factory()->admin()->create();
        $manager = User::factory()->manager()->create();
        $rep = $this->rep('Sara Hassan');

        $this->actingAs($manager)->get(route('settings.edit'))->assertForbidden();
        $this->actingAs($rep)->get(route('settings.edit'))->assertForbidden();
        $this->actingAs($admin)->get(route('settings.edit'))->assertOk();

        $this->actingAs($rep)->get(route('reps.create'))->assertForbidden();
        $this->actingAs($manager)->get(route('reps.create'))->assertForbidden();
        $this->actingAs($admin)->get(route('reps.create'))->assertOk();
    }

    public function test_a_manager_can_read_the_rules_but_not_change_them(): void
    {
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager)->get(route('rules.index'))->assertOk();
        $this->actingAs($manager)->get(route('rules.create'))->assertForbidden();
        $this->actingAs($manager)->post(route('rules.store'), [
            'name' => 'Sneaky rule',
            'priority' => 1,
            'field' => 'any',
            'strategy' => 'round_robin',
        ])->assertForbidden();
    }

    public function test_an_admin_can_create_a_rule_and_reorder_it(): void
    {
        $admin = User::factory()->admin()->create();
        $sara = $this->rep('Sara Hassan');

        $first = $this->rule(['name' => 'First', 'priority' => 1, 'field' => RuleField::Any, 'value' => null], [$sara]);

        $this->actingAs($admin)->post(route('rules.store'), [
            'name' => 'Cairo desk',
            'priority' => 2,
            'is_active' => '1',
            'field' => 'region',
            'operator' => 'in',
            'value' => 'cairo, giza',
            'strategy' => 'round_robin',
            'pool' => [$sara->getKey()],
        ])->assertRedirect(route('rules.index'));

        $created = \App\Models\AssignmentRule::query()->where('name', 'Cairo desk')->sole();

        $this->assertSame([$sara->getKey()], $created->pool()->pluck('users.id')->all());

        $this->actingAs($admin)
            ->post(route('rules.move', $created), ['direction' => 'up'])
            ->assertRedirect(route('rules.index'));

        $this->assertSame(1, $created->refresh()->priority);
        $this->assertSame(2, $first->refresh()->priority);
    }

    public function test_a_rep_can_mark_themselves_on_leave_but_not_a_teammate(): void
    {
        $sara = $this->rep('Sara Hassan');
        $omar = $this->rep('Omar Khaled');

        $this->actingAs($sara)
            ->patch(route('team.availability', $sara), ['availability' => 'on_leave'])
            ->assertRedirect();

        $this->assertSame(RepAvailability::OnLeave, $sara->refresh()->availability);

        $this->actingAs($sara)
            ->patch(route('team.availability', $omar), ['availability' => 'on_leave'])
            ->assertForbidden();

        $this->assertSame(RepAvailability::Available, $omar->refresh()->availability);
    }

    public function test_the_not_found_page_is_themed(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get('/no-such-page');

        $response->assertStatus(404);
        $response->assertSee('404');
        $response->assertSee('That page is not here');
        $response->assertSee('عبدالله الحسني', false);
        $response->assertSee('Log out');
    }

    public function test_an_unknown_api_route_answers_json_not_html(): void
    {
        [, $plain] = \App\Models\ApiKey::issue('Website form');

        $this->getJson('/api/v1/nope', ['X-Api-Key' => $plain])
            ->assertStatus(404)
            ->assertJsonPath('message', 'Not found.');
    }

    public function test_a_lead_with_a_breach_is_flagged_on_the_dashboard(): void
    {
        $admin = User::factory()->admin()->create();
        $sara = $this->rep('Sara Hassan');

        Lead::factory()->assignedTo($sara, now()->subHours(3))->create([
            'status' => LeadStatus::Assigned,
            'sla_breached_at' => now()->subHour(),
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Breached and still open');
    }

    public function test_login_signs_a_user_in(): void
    {
        $user = User::factory()->create(['email' => 'sara@example.com']);

        $this->post(route('login.store'), [
            'email' => 'sara@example.com',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_rejects_a_bad_password(): void
    {
        User::factory()->create(['email' => 'sara@example.com']);

        $this->post(route('login.store'), [
            'email' => 'sara@example.com',
            'password' => 'not-the-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_a_guest_is_sent_to_the_login_page(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }
}
