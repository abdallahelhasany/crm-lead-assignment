<?php

namespace Tests\Feature;

use App\Enums\LeadStatus;
use App\Enums\RuleField;
use App\Models\ApiKey;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\BuildsAssignmentScenarios;
use Tests\TestCase;

class LeadIntakeTest extends TestCase
{
    use BuildsAssignmentScenarios, RefreshDatabase;

    public function test_the_form_creates_and_routes_a_lead(): void
    {
        $admin = User::factory()->admin()->create();
        $sara = $this->rep('Sara Hassan');

        $this->rule(['name' => 'Catch all', 'priority' => 1, 'field' => RuleField::Any, 'value' => null], [$sara]);

        $this->actingAs($admin)->post(route('leads.store'), [
            'name' => 'Ahmed Fathy',
            'email' => 'Ahmed@Example.com',
            'company' => 'Nile Textiles',
            'region' => 'cairo',
            'source' => 'website',
            'product' => 'erp',
            'message' => 'Wants a stock module.',
        ])->assertRedirect();

        $lead = Lead::query()->sole();

        $this->assertSame('Ahmed Fathy', $lead->name);
        $this->assertSame('ahmed@example.com', $lead->email);
        $this->assertSame($sara->getKey(), $lead->assigned_to);
        $this->assertSame(LeadStatus::Assigned, $lead->status);
    }

    public function test_the_form_requires_a_name(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('leads.store'), ['email' => 'nobody@example.com'])
            ->assertSessionHasErrors('name');

        $this->assertSame(0, Lead::query()->count());
    }

    public function test_the_api_refuses_a_request_without_a_key(): void
    {
        $this->postJson('/api/v1/leads', ['name' => 'Ahmed Fathy'])
            ->assertStatus(401)
            ->assertJsonPath('message', 'Send an API key as a Bearer token or in the X-Api-Key header.');
    }

    public function test_the_api_refuses_an_unknown_key(): void
    {
        $this->postJson('/api/v1/leads', ['name' => 'Ahmed Fathy'], ['X-Api-Key' => 'lra_not_a_real_key'])
            ->assertStatus(401);
    }

    public function test_the_api_creates_and_routes_a_lead(): void
    {
        $sara = $this->rep('Sara Hassan');

        $this->rule(['name' => 'Catch all', 'priority' => 1, 'field' => RuleField::Any, 'value' => null], [$sara]);

        [, $plain] = ApiKey::issue('Website form');

        $response = $this->postJson('/api/v1/leads', [
            'name' => 'Dalia Mansour',
            'email' => 'dalia@example.com',
            'region' => 'cairo',
            'product' => 'crm',
        ], ['X-Api-Key' => $plain]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'assigned')
            ->assertJsonPath('data.assigned_to.name', 'Sara Hassan')
            ->assertJsonPath('assignment.assigned', true)
            ->assertJsonPath('assignment.rule', 'Catch all');

        $lead = Lead::query()->sole();

        $this->assertSame('api', $lead->source);
        $this->assertSame($sara->getKey(), $lead->assigned_to);
    }

    public function test_the_api_accepts_a_bearer_token_too(): void
    {
        $sara = $this->rep('Sara Hassan');

        $this->rule(['name' => 'Catch all', 'priority' => 1, 'field' => RuleField::Any, 'value' => null], [$sara]);

        [, $plain] = ApiKey::issue('Partner feed');

        $this->withHeader('Authorization', 'Bearer '.$plain)
            ->postJson('/api/v1/leads', ['name' => 'Karim Sobhy'])
            ->assertCreated();
    }

    public function test_the_api_rejects_a_bad_payload(): void
    {
        [, $plain] = ApiKey::issue('Website form');

        $this->postJson('/api/v1/leads', ['email' => 'not-an-email'], ['X-Api-Key' => $plain])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email']);
    }

    public function test_the_api_records_when_the_key_was_last_used(): void
    {
        [$key, $plain] = ApiKey::issue('Website form');

        $this->assertNull($key->last_used_at);

        $this->postJson('/api/v1/leads', ['name' => 'Mostafa Zaki'], ['X-Api-Key' => $plain]);

        $this->assertNotNull($key->refresh()->last_used_at);
    }

    public function test_the_api_queues_a_lead_when_no_rule_matches(): void
    {
        $sara = $this->rep('Sara Hassan');

        $this->rule(['name' => 'Cairo only', 'priority' => 1, 'field' => RuleField::Region, 'value' => 'cairo'], [$sara]);

        [, $plain] = ApiKey::issue('Website form');

        $this->postJson('/api/v1/leads', ['name' => 'Rana Ibrahim', 'region' => 'alexandria'], ['X-Api-Key' => $plain])
            ->assertCreated()
            ->assertJsonPath('data.status', 'unassigned')
            ->assertJsonPath('assignment.assigned', false);

        $this->assertStringContainsString('No eligible rep', Lead::query()->sole()->unassigned_reason);
    }

    public function test_a_csv_import_routes_good_rows_and_reports_the_bad_one(): void
    {
        $admin = User::factory()->admin()->create();
        $sara = $this->rep('Sara Hassan');

        $this->rule(['name' => 'Catch all', 'priority' => 1, 'field' => RuleField::Any, 'value' => null], [$sara]);

        $csv = "name,email,region,source,product\n"
            ."Nour El Din,nour@example.com,cairo,website,erp\n"
            .",missing@example.com,cairo,website,erp\n"
            ."Hala Fathy,not-an-email,giza,referral,crm\n"
            ."Ali Gamal,ali@example.com,alexandria,partner,web-platform\n";

        $response = $this->actingAs($admin)->post(route('imports.store'), [
            'file' => UploadedFile::fake()->createWithContent('leads.csv', $csv),
        ]);

        $response->assertRedirect(route('imports.create'));
        $response->assertSessionHas('import_report');

        $report = session('import_report');

        $this->assertSame(2, $report['assigned']);
        $this->assertCount(2, $report['errors']);
        $this->assertSame(3, $report['errors'][0]['row']);
        $this->assertSame(4, $report['errors'][1]['row']);
        $this->assertSame(2, Lead::query()->count());
        $this->assertSame(2, Lead::query()->where('assigned_to', $sara->getKey())->count());
    }

    public function test_a_csv_without_a_name_column_is_refused(): void
    {
        $admin = User::factory()->admin()->create();

        $csv = "email,region\nsomeone@example.com,cairo\n";

        $this->actingAs($admin)->post(route('imports.store'), [
            'file' => UploadedFile::fake()->createWithContent('leads.csv', $csv),
        ])->assertSessionHasErrors('file');

        $this->assertSame(0, Lead::query()->count());
    }
}
