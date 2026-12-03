<?php

namespace App\Http\Requests;

use App\Enums\RuleField;
use App\Enums\RuleOperator;
use App\Enums\RuleStrategy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAssignmentRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'priority' => $this->input('priority', $this->suggestedPriority()),
        ]);

        if ($this->input('field') === RuleField::Any->value) {
            $this->merge(['operator' => RuleOperator::Equals->value, 'value' => null]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'priority' => ['required', 'integer', 'min:1', 'max:999'],
            'is_active' => ['boolean'],
            'field' => ['required', Rule::in(array_column(RuleField::cases(), 'value'))],
            'operator' => ['required', Rule::in(array_column(RuleOperator::cases(), 'value'))],
            'value' => ['nullable', 'string', 'max:255', Rule::requiredIf(fn () => $this->input('field') !== RuleField::Any->value)],
            'strategy' => ['required', Rule::in(array_column(RuleStrategy::cases(), 'value'))],
            'fixed_user_id' => ['nullable', 'integer', 'exists:users,id', Rule::requiredIf(fn () => $this->input('strategy') === RuleStrategy::Fixed->value)],
            'pool' => ['nullable', 'array'],
            'pool.*' => ['integer', 'exists:users,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'value.required' => 'A rule that targets a field needs a value to compare against.',
            'fixed_user_id.required' => 'Pick the rep this rule always assigns to.',
        ];
    }

    private function suggestedPriority(): int
    {
        return (int) (\App\Models\AssignmentRule::query()->max('priority') ?? 0) + 1;
    }
}
