<?php

namespace App\Http\Requests;

use App\Enums\RepAvailability;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRepRequest extends FormRequest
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
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:32'],
            'role' => ['required', Rule::in(array_column(UserRole::cases(), 'value'))],
            'availability' => ['required', Rule::in(array_column(RepAvailability::cases(), 'value'))],
            'daily_cap' => ['nullable', 'integer', 'min:1', 'max:999'],
            'monthly_cap' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'password.confirmed' => 'The two passwords do not match.',
        ];
    }
}
