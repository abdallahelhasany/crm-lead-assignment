<?php

namespace App\Models;

use App\Enums\AssignmentType;
use App\Enums\RuleStrategy;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'lead_id', 'from_user_id', 'to_user_id', 'assignment_rule_id', 'actor_id',
    'type', 'strategy', 'reason', 'meta',
])]
class AssignmentEvent extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => AssignmentType::class,
            'strategy' => RuleStrategy::class,
            'meta' => 'array',
        ];
    }

    /** @return BelongsTo<Lead, $this> */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /** @return BelongsTo<User, $this> */
    public function fromUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function toUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /** @return BelongsTo<AssignmentRule, $this> */
    public function rule(): BelongsTo
    {
        return $this->belongsTo(AssignmentRule::class, 'assignment_rule_id');
    }

    public function headline(): string
    {
        return match ($this->type) {
            AssignmentType::Auto => 'Assigned automatically',
            AssignmentType::Manual => 'Reassigned by hand',
            AssignmentType::SlaEscalation => 'SLA breached, reassigned',
            AssignmentType::ReturnedToQueue => 'Waiting for an eligible rep',
        };
    }
}
