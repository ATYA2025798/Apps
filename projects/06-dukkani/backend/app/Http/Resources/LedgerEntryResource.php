<?php

namespace App\Http\Resources;

use App\Models\LedgerEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin LedgerEntry */
class LedgerEntryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_uuid' => $this->client_uuid,
            'customer_id' => $this->customer_id,
            'type' => $this->type->value,
            'amount_minor' => $this->amount_minor,
            'currency' => $this->currency->value,
            'foreign_amount_minor' => $this->foreign_amount_minor,
            'exchange_rate' => (string) $this->exchange_rate,
            'sale_id' => $this->sale_id,
            'reverses_id' => $this->reverses_id,
            'note' => $this->note,
            'occurred_at' => $this->occurred_at->toIso8601String(),
        ];
    }
}
