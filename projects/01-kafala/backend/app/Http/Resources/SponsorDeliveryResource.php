<?php

namespace App\Http\Resources;

use App\Models\Delivery;
use App\Support\Period;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Delivery */
class SponsorDeliveryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'period_month' => $this->period_month,
            'period_label' => Period::arabicMonth($this->period_month),
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            'amount_ils_minor' => $this->amount_ils_minor,
            'video_url' => $this->video_id ? url("/api/v1/sponsor/deliveries/{$this->id}/video") : null,
            'video_duration_seconds' => $this->video?->duration_seconds,
            'share_url' => $this->shareLink && ! $this->shareLink->isExpired() ? $this->shareLink->url() : null,
            'viewed' => $this->shareLink?->first_viewed_at !== null,
            'first_viewed_at' => $this->shareLink?->first_viewed_at?->toIso8601String(),
        ];
    }
}
