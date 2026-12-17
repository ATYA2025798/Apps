<?php

namespace App\Http\Resources;

use App\Models\Part;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Spare part for the technician's picker (no cost price — that is for the owner). @mixin Part */
class PartResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'sku' => $this->sku,
            'compatible_models' => $this->compatible_models ?? [],
            'sell_price' => $this->sell_price,
            'currency' => $this->currency,
            'quantity' => $this->quantity,
            'is_low' => $this->isLow(),
        ];
    }
}
