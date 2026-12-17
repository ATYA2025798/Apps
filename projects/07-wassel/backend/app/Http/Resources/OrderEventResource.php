<?php

namespace App\Http\Resources;

use App\Models\OrderEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin OrderEvent */
class OrderEventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'reason' => $this->reason?->value,
            'reason_label' => $this->reason?->label(),
            'note' => $this->note,
            'happened_at' => $this->happened_at->toIso8601String(),
        ];
    }
}
