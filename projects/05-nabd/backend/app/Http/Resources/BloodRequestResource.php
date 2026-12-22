<?php

namespace App\Http\Resources;

use App\Models\BloodRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A blood request as shown to donors (no patient data beyond the 2-letter initials) and to its hospital.
 * Extra keys: `distance_km`, `my_response` (donor view) are added by the controller.
 *
 * @mixin BloodRequest
 */
class BloodRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $hospital = $this->hospital;

        return [
            'id' => $this->id,
            'client_uuid' => $this->client_uuid,
            'blood_type' => $this->blood_type->value,
            'component' => $this->component->value,
            'component_label' => $this->component->label(),
            'urgency' => $this->urgency->value,
            'urgency_label' => $this->urgency->label(),
            'units_needed' => $this->units_needed,
            'units_received' => $this->units_received,
            'units_remaining' => $this->unitsRemaining(),
            'patient_initials' => $this->patient_initials,
            'department' => $this->department,
            'notes' => $this->notes,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'expires_at' => $this->expires_at->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'fulfilled_at' => $this->fulfilled_at?->toIso8601String(),
            'hospital' => [
                'id' => $hospital->id,
                'name' => $hospital->name,
                'city' => $hospital->city,
                'address' => $hospital->address,
                'blood_bank_phone' => $hospital->blood_bank_phone,
                'lat' => $hospital->lat,
                'lng' => $hospital->lng,
                'verified' => $hospital->isVerified(),
            ],
            'distance_km' => $this->when(isset($this->resource->distance_km), fn () => $this->resource->distance_km),
            'my_response' => $this->when(isset($this->resource->my_response), fn () => $this->resource->my_response),
            'coming' => $this->when(isset($this->resource->coming), fn () => $this->resource->coming), // other donors who promised
            'can_accept' => $this->when(isset($this->resource->can_accept), fn () => $this->resource->can_accept),
            'responses_summary' => $this->when($this->relationLoaded('responses'), fn () => $this->responses->countBy(fn ($r) => $r->status->value)),
        ];
    }
}
