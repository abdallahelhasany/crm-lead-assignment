<?php

namespace App\Services;

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\User;
use App\Services\Assignment\AssignmentEngine;
use App\Services\Assignment\AssignmentOutcome;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The single way a lead enters the system: web form, CSV row or API call.
 */
class LeadIntake
{
    public function __construct(private readonly AssignmentEngine $engine) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function intake(array $data, ?User $actor = null, string $defaultSource = 'website'): AssignmentOutcome
    {
        return DB::transaction(function () use ($data, $actor, $defaultSource): AssignmentOutcome {
            $lead = Lead::create([
                'name' => $this->text($data['name'] ?? null) ?? 'Unnamed lead',
                'email' => $this->email($data['email'] ?? null),
                'phone' => $this->text($data['phone'] ?? null),
                'company' => $this->text($data['company'] ?? null),
                'region' => $this->text($data['region'] ?? null),
                'source' => $this->text($data['source'] ?? null) ?? $defaultSource,
                'product' => $this->text($data['product'] ?? null),
                'message' => $this->text($data['message'] ?? null),
                'status' => LeadStatus::Unassigned,
                'meta' => is_array($data['meta'] ?? null) ? $data['meta'] : null,
            ]);

            return $this->engine->assign($lead, $actor);
        });
    }

    private function text(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $clean = preg_replace('/\s+/u', ' ', trim((string) $value)) ?? '';

        return $clean === '' ? null : Str::limit($clean, 250, '');
    }

    private function email(mixed $value): ?string
    {
        $clean = $this->text($value);

        return $clean === null ? null : Str::lower($clean);
    }
}
