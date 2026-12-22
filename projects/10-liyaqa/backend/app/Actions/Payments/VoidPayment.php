<?php

namespace App\Actions\Payments;

use App\Exceptions\BusinessRuleException;
use App\Models\Payment;
use Illuminate\Support\Str;

/** A payment typed wrong, or given back to the member: it leaves the totals; the row, its reason and who did it stay on record. */
class VoidPayment
{
    public function handle(Payment $payment, string $reason): void
    {
        if ($payment->trashed()) {
            throw new BusinessRuleException(__('liyaqa.errors.payment_voided'), 'payment');
        }
        $payment->update(['notes' => Str::limit(trim(($payment->notes ? $payment->notes.' | ' : '').$reason), 250)]);
        $payment->delete();
    }
}
