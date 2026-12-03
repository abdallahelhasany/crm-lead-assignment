<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Services\Assignment\EligibilityChecker;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ReassignLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canRouteLeads() === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'reason' => ['required', 'string', 'min:10', 'max:500'],
            'override_cap' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'A reassignment needs a reason, so the log explains it later.',
            'reason.min' => 'Write at least 10 characters for the reason.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $rep = User::query()->find($this->integer('user_id'));

            if ($rep === null) {
                return;
            }

            if (! $rep->acceptsLeads()) {
                $validator->errors()->add('user_id', $rep->name.' is '.strtolower($rep->availability->label()).' and cannot take leads.');

                return;
            }

            if ($this->boolean('override_cap')) {
                return;
            }

            $blocked = app(EligibilityChecker::class)->reason($rep);

            if ($blocked !== null) {
                $validator->errors()->add('user_id', $rep->name.' is '.$blocked.'. Tick the cap override to assign anyway.');
            }
        });
    }
}
