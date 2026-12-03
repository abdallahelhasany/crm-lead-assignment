<?php

namespace Database\Factories;

use App\Enums\RepAvailability;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('+2010#######'),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role' => UserRole::Rep,
            'availability' => RepAvailability::Available,
            'daily_cap' => 10,
            'monthly_cap' => 100,
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => UserRole::Admin, 'daily_cap' => null, 'monthly_cap' => null]);
    }

    public function manager(): static
    {
        return $this->state(fn () => ['role' => UserRole::Manager, 'daily_cap' => null, 'monthly_cap' => null]);
    }

    public function onLeave(): static
    {
        return $this->state(fn () => ['availability' => RepAvailability::OnLeave]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['availability' => RepAvailability::Inactive]);
    }

    public function capped(int $daily, ?int $monthly = null): static
    {
        return $this->state(fn () => ['daily_cap' => $daily, 'monthly_cap' => $monthly ?? $daily * 20]);
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }
}
