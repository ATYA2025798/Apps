<?php

namespace App\Http\Resources;

use App\Models\MeterReading;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MeterReading */
class ReadingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_uuid' => $this->client_uuid,
            'subscriber_id' => $this->subscriber_id,
            'meter_id' => $this->meter_id,
            'value' => $this->value,
            'consumption' => $this->consumption,
            'flag' => $this->flag->value,
            'flag_label' => $this->flag->label(),
            'read_at' => $this->read_at?->toIso8601String(),
            'photo_url' => $this->photoUrl(),
            'needs_photo' => $this->needsPhoto(),
        ];
    }
}
