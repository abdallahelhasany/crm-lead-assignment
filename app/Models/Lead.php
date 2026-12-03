<?php

namespace App\Models;

use App\Enums\LeadStatus;
use Database\Factories\LeadFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

#[Fillable([
    'name', 'email', 'phone', 'company', 'region', 'source', 'product', 'message',
    'status', 'assigned_to', 'assigned_at', 'first_contacted_at', 'sla_due_at',
    'sla_breached_at', 'escalation_level', 'unassigned_reason', 'meta',
])]
class Lead extends Model
{
    /** @use HasFactory<LeadFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => LeadStatus::class,
            'assigned_at' => 'datetime',
            'first_contacted_at' => 'datetime',
            'sla_due_at' => 'datetime',
            'sla_breached_at' => 'datetime',
            'escalation_level' => 'integer',
            'meta' => 'array',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /** @return HasMany<AssignmentEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(AssignmentEvent::class)->orderByDesc('id');
    }

    /** @param Builder<Lead> $query */
    public function scopeWaiting(Builder $query): void
    {
        $query->whereNull('assigned_to')->where('status', LeadStatus::Unassigned->value);
    }

    /** @param Builder<Lead> $query */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', [LeadStatus::Assigned->value, LeadStatus::Contacted->value]);
    }

    /** @param Builder<Lead> $query */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $like = '%'.$term.'%';

        $query->where(function (Builder $inner) use ($like) {
            $inner->where('name', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhere('phone', 'like', $like)
                ->orWhere('company', 'like', $like);
        });
    }

    public function receivedLabel(): string
    {
        if ($this->created_at === null) {
            return '—';
        }

        return $this->created_at->isToday()
            ? $this->created_at->format('H:i')
            : $this->created_at->format('j M');
    }

    public function isWaiting(): bool
    {
        return $this->assigned_to === null;
    }

    public function isContacted(): bool
    {
        return $this->first_contacted_at !== null;
    }

    public function isSlaBreached(): bool
    {
        return $this->sla_breached_at !== null;
    }

    public function slaIsOverdue(): bool
    {
        return $this->sla_due_at !== null
            && ! $this->isContacted()
            && $this->sla_due_at->isPast();
    }

    public function slaIsAtRisk(int $minutes = 15): bool
    {
        return $this->sla_due_at !== null
            && ! $this->isContacted()
            && ! $this->isSlaBreached()
            && $this->sla_due_at->isFuture()
            && $this->sla_due_at->lessThanOrEqualTo(now()->addMinutes($minutes));
    }

    public function slaTone(): string
    {
        if ($this->isContacted()) {
            return 'ok';
        }

        if ($this->isSlaBreached() || $this->slaIsOverdue()) {
            return 'danger';
        }

        if ($this->slaIsAtRisk()) {
            return 'warn';
        }

        return $this->sla_due_at === null ? 'muted' : 'sky';
    }

    public function slaLabel(): string
    {
        if ($this->isContacted()) {
            return 'Met';
        }

        if ($this->isSlaBreached()) {
            return 'Breached';
        }

        if ($this->sla_due_at === null) {
            return 'Not running';
        }

        if ($this->sla_due_at->isPast()) {
            return 'Overdue by '.$this->humanGap($this->sla_due_at);
        }

        return 'Due in '.$this->humanGap($this->sla_due_at);
    }

    private function humanGap(Carbon $moment): string
    {
        $minutes = (int) round(abs($moment->diffInMinutes(now())));

        if ($minutes < 60) {
            return max($minutes, 1).' min';
        }

        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return $rest === 0 ? $hours.' h' : $hours.' h '.$rest.' min';
    }
}
