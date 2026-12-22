<?php

namespace App\Http\Resources;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Booking */
class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_uuid' => $this->client_uuid,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            // false = nobody took attendance yet (the job turns a started booking into no_show by itself)
            'marked' => $this->marked_by !== null,
            'credit_refunded' => $this->credit_refunded,
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'session' => $this->whenLoaded('session', fn () => new SessionResource($this->session)),
            'member' => $this->whenLoaded('member', fn () => ['id' => $this->member->id, 'name' => $this->member->name, 'membership_no' => $this->member->membership_no]),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
