<?php

namespace Database\Factories;

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<Lead>
 */
class LeadFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('+2010#######'),
            'company' => fake()->company(),
            'region' => fake()->randomElement(['cairo', 'giza', 'alexandria', 'mansoura', 'delta']),
            'source' => fake()->randomElement(['website', 'referral', 'linkedin', 'cold-call']),
            'product' => fake()->randomElement(['erp', 'crm', 'web-platform', 'mobile-app']),
            'message' => fake()->sentence(12),
            'status' => LeadStatus::Unassigned,
        ];
    }

    public function forRegion(string $region): static
    {
        return $this->state(fn () => ['region' => $region]);
    }

    public function fromSource(string $source): static
    {
        return $this->state(fn () => ['source' => $source]);
    }

    public function assignedTo(User $rep, ?Carbon $at = null, int $slaMinutes = 60): static
    {
        $at ??= Carbon::now();

        return $this->state(fn () => [
            'status' => LeadStatus::Assigned,
            'assigned_to' => $rep->getKey(),
            'assigned_at' => $at,
            'sla_due_at' => $at->copy()->addMinutes($slaMinutes),
        ]);
    }

    public function contacted(?Carbon $at = null): static
    {
        $at ??= Carbon::now();

        return $this->state(fn () => [
            'status' => LeadStatus::Contacted,
            'first_contacted_at' => $at,
        ]);
    }
}
