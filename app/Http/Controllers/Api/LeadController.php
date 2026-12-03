<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreApiLeadRequest;
use App\Models\Lead;
use App\Services\LeadIntake;
use Illuminate\Http\JsonResponse;

class LeadController extends Controller
{
    public function store(StoreApiLeadRequest $request, LeadIntake $intake): JsonResponse
    {
        $outcome = $intake->intake($request->validated(), null, 'api');

        return response()->json([
            'data' => $this->serialise($outcome->lead->load('assignee')),
            'assignment' => [
                'assigned' => $outcome->assigned(),
                'rep' => $outcome->assignee?->only(['id', 'name', 'email']),
                'rule' => $outcome->rule?->name,
                'reason' => $outcome->reason,
            ],
        ], 201);
    }

    public function show(Lead $lead): JsonResponse
    {
        return response()->json(['data' => $this->serialise($lead->load('assignee'))]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serialise(Lead $lead): array
    {
        return [
            'id' => $lead->getKey(),
            'name' => $lead->name,
            'email' => $lead->email,
            'phone' => $lead->phone,
            'company' => $lead->company,
            'region' => $lead->region,
            'source' => $lead->source,
            'product' => $lead->product,
            'status' => $lead->status->value,
            'assigned_to' => $lead->assignee?->only(['id', 'name']),
            'assigned_at' => $lead->assigned_at?->toIso8601String(),
            'sla_due_at' => $lead->sla_due_at?->toIso8601String(),
            'escalation_level' => $lead->escalation_level,
            'created_at' => $lead->created_at?->toIso8601String(),
        ];
    }
}
