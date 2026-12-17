<?php

namespace App\Http\Resources;

use App\Models\CollectionSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CollectionSession */
class CollectionSessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'day' => $this->day->toDateString(),
            'payments_count' => $this->payments_count,
            'collected_cash_minor' => $this->collected_cash_minor,
            'handed_over_minor' => $this->handed_over_minor,
            'difference_minor' => $this->difference_minor,
            'closed_at' => $this->closed_at?->toIso8601String(),
            'confirmed' => $this->confirmed_at !== null,
        ];
    }
}
