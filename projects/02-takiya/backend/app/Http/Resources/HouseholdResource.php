<?php

namespace App\Http\Resources;

use App\Models\Household;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What a distributor's phone stores offline for its point. The phone number is not included:
 * the scanner only needs the name, card number, members count and QR token.
 *
 * @mixin Household
 */
class HouseholdResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'card_number' => $this->card_number,
            'head_name' => $this->head_name,
            'members_count' => $this->members_count,
            'default_point_id' => $this->default_point_id,
            'qr_token' => $this->qr_token,
            'status' => $this->status->value,
            'special_needs' => $this->special_needs,
            'deleted' => $this->trashed() || ($request->filled('point') && $this->default_point_id !== $request->integer('point')),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
