<?php

namespace App\Http\Resources;

use App\Models\DeliverySession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin DeliverySession */
class SessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_uuid' => $this->client_uuid,
            'date' => $this->date->toDateString(),
            'region' => $this->region,
            'status' => $this->status->value,
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
