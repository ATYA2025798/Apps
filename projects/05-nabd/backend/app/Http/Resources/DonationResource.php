<?php

namespace App\Http\Resources;

use App\Models\Donation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Donation */
class DonationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'donated_on' => $this->donated_on->toDateString(),
            'component' => $this->component->value,
            'component_label' => $this->component->label(),
            'hospital' => ['id' => $this->hospital_id, 'name' => $this->hospital?->name, 'city' => $this->hospital?->city],
            'request_id' => $this->blood_request_id,
            'confirmed' => $this->confirmed_at !== null,
            'confirmed_at' => $this->confirmed_at?->toIso8601String(),
        ];
    }
}
