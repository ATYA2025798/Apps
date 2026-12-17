<?php

namespace App\Http\Resources;

use App\Models\ClassSession;
use App\Support\Clock;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ClassSession
 *
 * Expects `booked_count` (withCount) and optionally `my_booking` (set by the controller).
 */
class SessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $booked = (int) ($this->booked_count ?? $this->seatsTaken());
        $my = $this->my_booking ?? null;

        return [
            'id' => $this->id,
            'class' => ['id' => $this->gym_class_id, 'name' => $this->gymClass?->name],
            'trainer' => $this->gymClass?->trainer?->user?->name,
            'section' => ['id' => $this->gymClass?->section_id, 'name' => $this->gymClass?->section?->name],
            'starts_at' => $this->starts_at->toIso8601String(),
            'ends_at' => $this->ends_at->toIso8601String(),
            'local_date' => Clock::today($this->starts_at),
            'local_time' => Clock::local($this->starts_at)->format('H:i'),
            'capacity' => $this->capacity,
            'booked' => $booked,
            'seats_left' => max(0, $this->capacity - $booked),
            'is_cancelled' => $this->is_cancelled,
            'my_booking' => $my ? ['id' => $my->id, 'status' => $my->status->value, 'client_uuid' => $my->client_uuid] : null,
        ];
    }
}
