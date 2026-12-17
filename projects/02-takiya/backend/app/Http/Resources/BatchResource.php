<?php

namespace App\Http\Resources;

use App\Models\CookingBatch;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CookingBatch */
class BatchResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'date' => $this->date->toDateString(),
            'dish' => $this->dish,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'portions_cooked' => $this->portions_cooked,
        ];
    }
}
