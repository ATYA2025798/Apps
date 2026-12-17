<?php

namespace App\Actions\Payments;

use App\Enums\PaymentMethod;
use App\Exceptions\BusinessRuleException;
use App\Models\Installment;
use App\Models\User;
use App\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Mark an installment paid: method, sequential receipt number RC-YYYY-000001, ILS rate snapshot.
 *
 * Numbering = MAX(receipt_no) FOR UPDATE + a unique index. On MySQL two concurrent payments of the first
 * receipt of a year both take a gap lock on the empty range and one is chosen as deadlock victim; the whole
 * transaction is then retried (up to 3 attempts) instead of surfacing a 500. The year is the local (Gaza) year.
 */
class RecordPayment
{
    /** Retries apply only when this is the outermost transaction (Laravel rethrows inside nested ones). */
    public const ATTEMPTS = 3;

    public function handle(Installment $installment, PaymentMethod $method, User $by, ?CarbonImmutable $paidAt = null): Installment
    {
        if ($installment->isPaid()) {
            throw new BusinessRuleException(__('academia.payment.already_paid'), 'installment');
        }
        $paidAt ??= CarbonImmutable::now();

        return DB::transaction(function () use ($installment, $method, $by, $paidAt) {
            // Re-check under a row lock: two quick clicks must not both record (and renumber) the payment.
            $installment = Installment::query()->lockForUpdate()->findOrFail($installment->id);
            if ($installment->isPaid()) {
                throw new BusinessRuleException(__('academia.payment.already_paid'), 'installment');
            }
            $year = $paidAt->setTimezone(Clock::TZ)->year;
            $prefix = 'RC-'.$year.'-';
            $last = Installment::query()->where('receipt_no', 'like', $prefix.'%')->lockForUpdate()->max('receipt_no');
            $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;
            $installment->update([
                'paid_at' => $paidAt,
                'payment_method' => $method,
                'receipt_no' => $prefix.str_pad((string) $next, 6, '0', STR_PAD_LEFT),
                'fx_rate_to_ils' => (float) config('academia.fx_to_ils.'.$installment->currency->value, 1),
                'received_by' => $by->id,
            ]);

            return $installment->refresh();
        }, self::ATTEMPTS);
    }
}
