<?php

namespace App\Http\Requests;

use App\Enums\RepAvailability;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAvailabilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('rep');

        return $this->user()?->isAdmin() === true || $this->user()?->getKey() === $target?->getKey();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'availability' => ['required', Rule::in(array_column(RepAvailability::cases(), 'value'))],
        ];
    }
}
