<?php

namespace App\Http\Resources;

use App\Models\Delivery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Delivery */
class AgentDeliveryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_uuid' => $this->client_uuid,
            'session_uuid' => $this->session?->client_uuid,
            'payment_id' => $this->payment_id,
            'orphan_id' => $this->sponsorship?->orphan_id,
            'period_month' => $this->period_month,
            'amount_ils_minor' => $this->amount_ils_minor,
            'status' => $this->status->value,
            'rejection_reason' => $this->rejection_reason,
            'video' => $this->video ? [
                'upload_id' => $this->video->upload_id,
                'status' => $this->video->processing_status->value,
                'duration_seconds' => $this->video->duration_seconds,
            ] : null,
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
