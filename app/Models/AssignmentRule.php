<?php

namespace App\Models;

use App\Enums\RuleField;
use App\Enums\RuleOperator;
use App\Enums\RuleStrategy;
use Database\Factories\AssignmentRuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'priority', 'is_active', 'field', 'operator', 'value', 'strategy', 'fixed_user_id'])]
class AssignmentRule extends Model
{
    /** @use HasFactory<AssignmentRuleFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'priority' => 'integer',
            'is_active' => 'boolean',
            'field' => RuleField::class,
            'operator' => RuleOperator::class,
            'strategy' => RuleStrategy::class,
        ];
    }

    /** @return BelongsToMany<User, $this> */
    public function pool(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'rule_user', 'assignment_rule_id', 'user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function fixedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'fixed_user_id');
    }

    /** @return HasMany<AssignmentEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(AssignmentEvent::class);
    }

    /** @param Builder<AssignmentRule> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** @param Builder<AssignmentRule> $query */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('priority')->orderBy('id');
    }

    public function conditionLabel(): string
    {
        if ($this->field === RuleField::Any) {
            return 'Every lead that reaches this rule';
        }

        return $this->field->label().' '.$this->operator->label().' '.$this->value;
    }

    public function targetLabel(): string
    {
        if ($this->strategy === RuleStrategy::Fixed) {
            return 'Fixed: '.($this->fixedUser?->name ?? 'no rep chosen');
        }

        $count = $this->relationLoaded('pool') ? $this->pool->count() : $this->pool()->count();

        return $this->strategy->label().' over '.($count > 0 ? $count.' chosen rep'.($count === 1 ? '' : 's') : 'every active rep');
    }
}
