<?php

namespace App\Http\Resources;

use App\Models\MealClaim;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MealClaim */
class ClaimResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_uuid' => $this->client_uuid,
            'household_id' => $this->household_id,
            'batch_id' => $this->batch_id,
            'point_id' => $this->point_id,
            'portions' => $this->portions,
            'claimed_at' => $this->claimed_at->toIso8601String(),
            'conflict_flag' => $this->conflict_flag,
            'conflict_status' => $this->conflict_status?->value,
        ];
    }
}
