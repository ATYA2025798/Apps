<?php

namespace App\Http\Resources;

use App\Models\Payment;
use App\Support\Period;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Payment */
class SponsorPaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'receipt_number' => $this->receipt_number,
            'sponsorship_id' => $this->sponsorship_id,
            'period_month' => $this->period_month,
            'period_label' => Period::arabicMonth($this->period_month),
            'amount_minor' => $this->amount_minor,
            'currency' => $this->currency->value,
            'amount' => $this->formattedAmount(),
            'exchange_rate' => (string) $this->exchange_rate,
            'amount_ils_minor' => $this->amount_ils_minor,
            'paid_at' => $this->paid_at->toDateString(),
            'method' => $this->method->value,
            'method_label' => $this->method->label(),
            'receipt_url' => route('api.sponsor.receipt', $this->id),
        ];
    }
}
