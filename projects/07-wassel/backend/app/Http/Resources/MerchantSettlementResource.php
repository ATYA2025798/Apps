<?php

namespace App\Http\Resources;

use App\Models\MerchantSettlement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MerchantSettlement */
class MerchantSettlementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'period_from' => $this->period_from->toDateString(),
            'period_to' => $this->period_to->toDateString(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'orders_count' => $this->orders_count,
            'cod_collected' => $this->cod_collected,
            'fees_deducted' => $this->fees_deducted,
            'return_fees' => $this->return_fees,
            'payable' => $this->payable,
            'paid_at' => $this->paid_at?->toIso8601String(),
            'payment_reference' => $this->payment_reference,
        ];
    }
}
