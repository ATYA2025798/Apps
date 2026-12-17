<?php

namespace App\Http\Resources;

use App\Models\Product;
use App\Support\Qty;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/** @mixin Product — purchase cost is included only for the owner (cashiers never see profit). */
class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $owner = (bool) $request->user()?->isOwner();

        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'name' => $this->name,
            'barcode' => $this->barcode,
            'unit' => $this->unit->value,
            'sold_by_weight' => $this->sold_by_weight,
            'price_minor' => $this->price_minor,
            'cost_minor' => $this->when($owner, $this->cost_minor),
            'stock' => Qty::fromMilli($this->stock_milli),
            'low_stock' => Qty::fromMilli($this->low_stock_milli),
            'is_low' => $this->isLow(),
            'image_url' => $this->image_path ? Storage::disk('public')->url($this->image_path) : null,
            'is_active' => $this->is_active,
            'deleted' => $this->deleted_at !== null,
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
