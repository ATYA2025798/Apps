<?php

namespace App\Http\Resources;

use App\Models\DriverSettlement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin DriverSettlement */
class DriverSettlementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'date' => $this->date->toDateString(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'orders_count' => $this->orders_count,
            'collected_total' => $this->collected_total,
            'fees_total' => $this->fees_total,
            'driver_commission' => $this->driver_commission,
            'expected_handover' => $this->expected_handover,
            'received_amount' => $this->received_amount,
            'difference' => $this->difference,
            'closed_at' => $this->closed_at?->toIso8601String(),
            'notes' => $this->notes,
        ];
    }
}
