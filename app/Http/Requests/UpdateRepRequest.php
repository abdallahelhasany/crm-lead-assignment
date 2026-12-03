<?php

namespace App\Http\Requests;

use App\Enums\RepAvailability;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRepRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($this->route('rep'))],
            'phone' => ['nullable', 'string', 'max:32'],
            'role' => ['required', Rule::in(array_column(UserRole::cases(), 'value'))],
            'availability' => ['required', Rule::in(array_column(RepAvailability::cases(), 'value'))],
            'daily_cap' => ['nullable', 'integer', 'min:1', 'max:999'],
            'monthly_cap' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ];
    }
}
