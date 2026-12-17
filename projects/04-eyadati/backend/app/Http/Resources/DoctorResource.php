<?php

namespace App\Http\Resources;

use App\Models\Doctor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Doctor */
class DoctorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'clinic_id' => $this->clinic_id,
            'name' => $this->displayName(),
            'specialty' => $this->specialty,
            'fee' => $this->fee,
            'currency' => $this->currency,
            'room' => $this->room,
            'working_days' => $this->whenLoaded('schedules', fn () => $this->schedules->pluck('weekday')->map->value->unique()->values()),
        ];
    }
}
