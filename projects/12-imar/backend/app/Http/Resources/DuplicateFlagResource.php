<?php

namespace App\Http\Resources;

use App\Models\DuplicateFlag;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin DuplicateFlag */
class DuplicateFlagResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reason' => $this->reason->value,
            'reason_label' => $this->reason->label(),
            'distance_m' => $this->distance_m,
            'status' => $this->status->value,
        ];
    }
}
