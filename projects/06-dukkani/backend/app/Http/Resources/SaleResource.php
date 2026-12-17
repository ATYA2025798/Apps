<?php

namespace App\Http\Resources;

use App\Models\Sale;
use App\Support\Qty;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Sale — no cost/profit fields here: receipts are shown to cashiers too. */
class SaleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'client_uuid' => $this->client_uuid,
            'cashier_id' => $this->cashier_id,
            'customer_id' => $this->customer_id,
            'customer_name' => $this->customer?->name,
            'subtotal_minor' => $this->subtotal_minor,
            'discount_minor' => $this->discount_minor,
            'total_minor' => $this->total_minor,
            'payment_method' => $this->payment_method->value,
            'paid_cash_minor' => $this->paid_cash_minor,
            'paid_app_minor' => $this->paid_app_minor,
            'debt_minor' => $this->debt_minor,
            'currency' => $this->currency->value,
            'exchange_rate' => (string) $this->exchange_rate,
            'cash_foreign_minor' => $this->cash_foreign_minor,
            'limit_override' => $this->limit_override->value,
            'needs_review' => $this->limit_override->value === 'unverified' && $this->reviewed_at === null,
            'created_offline' => $this->created_offline,
            'sold_at' => $this->sold_at->toIso8601String(),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($i) => [
                'product_id' => $i->product_id,
                'name' => $i->name,
                'qty' => Qty::fromMilli($i->qty_milli),
                'unit_price_minor' => $i->unit_price_minor,
                'line_total_minor' => $i->line_total_minor,
            ])),
        ];
    }
}
