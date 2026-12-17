<?php

namespace App\Http\Resources;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Payment */
class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_uuid' => $this->client_uuid,
            'receipt_no' => $this->receipt_no,
            'subscriber_id' => $this->subscriber_id,
            'amount_minor' => $this->amount_minor,
            'currency' => $this->currency->value,
            'received_amount_minor' => $this->received_amount_minor,
            'received_currency' => $this->received_currency->value,
            'exchange_rate' => $this->exchange_rate,
            'method' => $this->method->value,
            'paid_at' => $this->paid_at->toIso8601String(),
            'receipt_url' => url("/api/v1/payments/{$this->id}/receipt.pdf"),
        ];
    }
}
