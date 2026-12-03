<?php

namespace App\Models;

use App\Enums\RepAvailability;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name', 'email', 'phone', 'password', 'role', 'availability',
    'daily_cap', 'monthly_cap', 'last_assigned_at',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'availability' => RepAvailability::class,
            'daily_cap' => 'integer',
            'monthly_cap' => 'integer',
            'last_assigned_at' => 'datetime',
        ];
    }

    /** @return HasMany<Lead, $this> */
    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class, 'assigned_to');
    }

    /** @return HasMany<AssignmentEvent, $this> */
    public function assignments(): HasMany
    {
        return $this->hasMany(AssignmentEvent::class, 'to_user_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isManager(): bool
    {
        return $this->role === UserRole::Manager;
    }

    public function isRep(): bool
    {
        return $this->role === UserRole::Rep;
    }

    public function canRouteLeads(): bool
    {
        return $this->isAdmin() || $this->isManager();
    }

    public function acceptsLeads(): bool
    {
        return $this->availability === RepAvailability::Available;
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];

        return strtoupper(implode('', array_map(
            fn (string $part) => mb_substr($part, 0, 1),
            array_slice($parts, 0, 2),
        )));
    }

    public function dailyCapLabel(): string
    {
        return $this->daily_cap === null ? 'No daily cap' : (string) $this->daily_cap;
    }

    public function monthlyCapLabel(): string
    {
        return $this->monthly_cap === null ? 'No monthly cap' : (string) $this->monthly_cap;
    }
}
