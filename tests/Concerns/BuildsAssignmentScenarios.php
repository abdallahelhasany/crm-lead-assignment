<?php

namespace Tests\Concerns;

use App\Enums\AssignmentType;
use App\Models\AssignmentRule;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

trait BuildsAssignmentScenarios
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function rep(string $name, array $attributes = []): User
    {
        return User::factory()->create(array_merge(['name' => $name], $attributes));
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int, User>  $pool
     */
    protected function rule(array $attributes = [], array $pool = []): AssignmentRule
    {
        $rule = AssignmentRule::factory()->create($attributes);

        if ($pool !== []) {
            $rule->pool()->sync(collect($pool)->map(fn (User $user) => $user->getKey())->all());
        }

        return $rule;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function lead(array $attributes = []): Lead
    {
        return Lead::factory()->create($attributes);
    }

    /**
     * Record an assignment that happened earlier, so load and caps can be set up.
     */
    protected function priorAssignment(User $rep, ?Carbon $at = null): void
    {
        $lead = Lead::factory()->create();
        $at ??= now();

        DB::table('assignment_events')->insert([
            'lead_id' => $lead->getKey(),
            'to_user_id' => $rep->getKey(),
            'type' => AssignmentType::Auto->value,
            'reason' => 'Earlier assignment recorded by the test.',
            'created_at' => $at,
            'updated_at' => $at,
        ]);
    }
}
