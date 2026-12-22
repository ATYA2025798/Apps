<?php

namespace App\Http\Resources;

use App\Models\AvailabilityAlert;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AvailabilityAlert */
class AlertResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'medicine' => $this->medicine ? ['id' => $this->medicine->id, 'name' => $this->medicine->displayName()] : null,
            'active_ingredient' => $this->activeIngredient ? ['id' => $this->activeIngredient->id, 'name' => $this->activeIngredient->displayName()] : null,
            'district' => $this->district,
            'lat' => $this->lat,
            'lng' => $this->lng,
            'radius_km' => $this->radius_km,
            'active' => $this->isActive(),
            'notified_at' => $this->notified_at?->toIso8601String(),
            'notified_pharmacy' => $this->notifiedPharmacy ? ['id' => $this->notifiedPharmacy->id, 'name' => $this->notifiedPharmacy->name, 'phone' => $this->notifiedPharmacy->phone] : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
