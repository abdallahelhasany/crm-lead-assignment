<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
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
            'sla_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'default_daily_cap' => ['required', 'integer', 'min:1', 'max:999'],
            'default_monthly_cap' => ['required', 'integer', 'min:1', 'max:9999'],
        ];
    }
}
