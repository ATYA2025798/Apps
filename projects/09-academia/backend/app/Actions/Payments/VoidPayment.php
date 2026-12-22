<?php

namespace App\Actions\Payments;

use App\Exceptions\BusinessRuleException;
use App\Models\Installment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * A payment recorded on the wrong student or the wrong installment: the installment is due again.
 * receipt_no stays on the row until it is paid again, so the voided number is never given to another payment
 * (RecordPayment takes MAX + 1). Who voided it, why and the old receipt stay in the activity log.
 */
class VoidPayment
{
    public function handle(Installment $installment, User $by, string $reason): Installment
    {
        return DB::transaction(function () use ($installment, $by, $reason) {
            $installment = Installment::query()->lockForUpdate()->findOrFail($installment->id);
            if (! $installment->isPaid()) {
                throw new BusinessRuleException(__('academia.payment.not_paid'), 'installment');
            }
            if ($installment->enrollment->activeCertificate()->exists()) {
                throw new BusinessRuleException(__('academia.payment.has_certificate'), 'installment');
            }
            activity()->performedOn($installment)->causedBy($by)->event('voided')->withProperties([
                'reason' => trim($reason), 'receipt_no' => $installment->receipt_no, 'amount_minor' => $installment->amount_minor,
                'paid_at' => $installment->paid_at?->toIso8601String(), 'received_by' => $installment->received_by,
            ])->log('payment voided');
            $installment->update(['paid_at' => null, 'payment_method' => null, 'fx_rate_to_ils' => null, 'received_by' => null]);

            return $installment->refresh();
        });
    }
}
