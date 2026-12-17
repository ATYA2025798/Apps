<?php

namespace App\Http\Resources;

use App\Models\BoqItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin BoqItem */
class BoqItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'category' => $this->category,
            'description_ar' => $this->description_ar,
            'description_en' => $this->description_en,
            'unit' => $this->unit->value,
            'unit_label' => $this->unit->label(),
            'unit_price' => $this->unit_price,
            'currency' => $this->currency,
            'is_active' => $this->is_active && $this->deleted_at === null,
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
