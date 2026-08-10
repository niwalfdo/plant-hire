<?php

namespace App\Http\Resources;

use App\Models\HireJob;
use App\Support\HireJobStatusTransition;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin HireJob */
class HireJobResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'customer_id' => $this->customer_id,
            'site_name' => $this->site_name,
            'site_address_line1' => $this->site_address_line1,
            'site_address_line2' => $this->site_address_line2,
            'site_city' => $this->site_city,
            'site_state' => $this->site_state,
            'site_postcode' => $this->site_postcode,
            'site_country' => $this->site_country,
            'planned_start_date' => $this->planned_start_date?->toDateString(),
            'planned_end_date' => $this->planned_end_date?->toDateString(),
            'actual_start_at' => $this->actual_start_at?->toIso8601String(),
            'actual_end_at' => $this->actual_end_at?->toIso8601String(),
            'status' => $this->status?->value,
            'allowed_transitions' => array_map(
                static fn ($status) => $status->value,
                HireJobStatusTransition::allowedFrom($this->status),
            ),
            'quoted_amount' => $this->quoted_amount,
            'created_by' => $this->created_by,
            'notes' => $this->notes,
            'customer' => new CustomerResource($this->whenLoaded('customer')),
            'creator' => new UserResource($this->whenLoaded('creator')),
            'assignments' => EquipmentAssignmentResource::collection($this->whenLoaded('assignments')),
            'status_histories' => HireJobStatusHistoryResource::collection($this->whenLoaded('statusHistories')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
