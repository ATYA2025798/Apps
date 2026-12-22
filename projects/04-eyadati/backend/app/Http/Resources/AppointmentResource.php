<?php

namespace App\Http\Resources;

use App\Models\Appointment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Appointment */
class AppointmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_uuid' => $this->client_uuid,
            'code' => $this->code,
            'clinic' => ['id' => $this->clinic_id, 'name' => $this->clinic?->name, 'phone' => $this->clinic?->phone],
            'doctor' => $this->doctor ? ['id' => $this->doctor->id, 'name' => $this->doctor->displayName(), 'specialty' => $this->doctor->specialty, 'room' => $this->doctor->room] : null,
            'patient' => $this->patient ? ['id' => $this->patient->id, 'name' => $this->personName()] : null,
            'date' => $this->date->toDateString(),
            'time' => $this->time,
            'starts_at' => $this->startsAt()->toIso8601String(),
            'source' => $this->source->value,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'notice' => $this->scheduleNotice(),
            'can_cancel' => $request->user()?->can('cancel', $this->resource) ?? false,
            'ticket_number' => $this->ticket?->number,
            'track_url' => url('/b/'.$this->code),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
