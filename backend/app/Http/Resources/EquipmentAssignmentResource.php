<?php

namespace App\Http\Resources;

use App\Models\EquipmentAssignment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin EquipmentAssignment */
class EquipmentAssignmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'hire_job_id' => $this->hire_job_id,
            'equipment_id' => $this->equipment_id,
            'operator_id' => $this->operator_id,
            'assigned_from' => $this->assigned_from?->toIso8601String(),
            'assigned_to' => $this->assigned_to?->toIso8601String(),
            'daily_rate' => $this->daily_rate,
            'status' => $this->status?->value,
            'notes' => $this->notes,
            'equipment' => new EquipmentResource($this->whenLoaded('equipment')),
            'operator' => new OperatorResource($this->whenLoaded('operator')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
