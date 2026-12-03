<?php

namespace Database\Factories;

use App\Enums\RuleField;
use App\Enums\RuleOperator;
use App\Enums\RuleStrategy;
use App\Models\AssignmentRule;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssignmentRule>
 */
class AssignmentRuleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Rule '.fake()->unique()->numberBetween(1, 9999),
            'priority' => fake()->numberBetween(1, 20),
            'is_active' => true,
            'field' => RuleField::Region,
            'operator' => RuleOperator::Equals,
            'value' => 'cairo',
            'strategy' => RuleStrategy::RoundRobin,
        ];
    }

    public function region(string $value, int $priority = 1): static
    {
        return $this->state(fn () => [
            'priority' => $priority,
            'field' => RuleField::Region,
            'operator' => RuleOperator::Equals,
            'value' => $value,
        ]);
    }

    public function anyLead(int $priority = 10): static
    {
        return $this->state(fn () => [
            'priority' => $priority,
            'field' => RuleField::Any,
            'operator' => RuleOperator::Equals,
            'value' => null,
        ]);
    }

    public function leastLoaded(): static
    {
        return $this->state(fn () => ['strategy' => RuleStrategy::LeastLoaded]);
    }

    public function fixedTo(User $rep): static
    {
        return $this->state(fn () => [
            'strategy' => RuleStrategy::Fixed,
            'fixed_user_id' => $rep->getKey(),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    /**
     * @param  array<int, User>  $reps
     */
    public function withPool(array $reps): static
    {
        return $this->afterCreating(function (AssignmentRule $rule) use ($reps): void {
            $rule->pool()->sync(collect($reps)->map->getKey()->all());
        });
    }
}
