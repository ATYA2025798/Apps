<?php

namespace App\Http\Resources;

use App\Models\Bill;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Bill */
class BillResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'period' => $this->whenLoaded('period', fn () => [
                'id' => $this->period->id,
                'type' => $this->period->type->value,
                'starts_on' => $this->period->starts_on->toDateString(),
                'ends_on' => $this->period->ends_on->toDateString(),
            ]),
            'billing_type' => $this->billing_type->value,
            'previous_reading' => $this->previous_reading,
            'current_reading' => $this->current_reading,
            'consumption_kwh' => $this->consumption_kwh,
            'amperes' => $this->amperes,
            'unit_price_minor' => $this->unit_price_minor,
            'amount_minor' => $this->amount_minor,
            'previous_balance_minor' => $this->previous_balance_minor,
            'total_minor' => $this->total_minor,
            'paid_minor' => $this->paid_minor,
            'outstanding_minor' => $this->outstanding(),
            'currency' => $this->currency->value,
            'due_date' => $this->due_date->toDateString(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'receipt_url' => url("/api/v1/bills/{$this->id}/receipt.pdf"),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
