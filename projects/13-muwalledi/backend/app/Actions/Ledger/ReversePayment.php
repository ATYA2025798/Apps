<?php

namespace App\Actions\Ledger;

use App\Actions\Collection\CloseSession;
use App\Enums\LedgerType;
use App\Exceptions\BusinessRuleException;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\PaymentCancelled;
use Illuminate\Support\Facades\DB;

/**
 * A payment typed wrongly (5000 for 50) or on the wrong account. The row and its receipt number stay, marked as cancelled;
 * the ledger gets the opposite entry, bills are re-allocated and the collector's settlement of that day follows.
 */
class ReversePayment
{
    public function __construct(private PostEntry $ledger, private AllocatePayments $allocate, private CloseSession $sessions) {}

    public function handle(Payment $payment, string $reason, User $by): Payment
    {
        if (! $by->isAdmin()) {
            throw new BusinessRuleException(__('muwalledi.errors.admin_only'));
        }
        if (trim($reason) === '') {
            throw new BusinessRuleException(__('muwalledi.errors.reversal_reason'), 'reason');
        }

        return DB::transaction(function () use ($payment, $reason, $by) {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($payment->reversed_at) {
                throw new BusinessRuleException(__('muwalledi.errors.already_reversed'));
            }
            $payment->update(['reversed_at' => now(), 'reversed_by' => $by->id, 'reversal_reason' => trim($reason)]);
            $this->ledger->handle($payment->subscriber, LedgerType::Adjustment, $payment->amount_minor, $payment,
                __('muwalledi.ledger.reversal', ['receipt' => $payment->receipt_no, 'reason' => trim($reason)]), $by->id);
            $this->allocate->handle($payment->subscriber);
            $this->sessions->refreshFor($payment);
            $payment->subscriber->user?->notify(new PaymentCancelled($payment));

            return $payment;
        });
    }
}
