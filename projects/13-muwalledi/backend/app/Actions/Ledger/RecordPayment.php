<?php

namespace App\Actions\Ledger;

use App\Actions\Collection\CloseSession;
use App\Actions\Service\CompleteServiceOrder;
use App\Enums\Currency;
use App\Enums\LedgerType;
use App\Enums\PaymentMethod;
use App\Exceptions\BusinessRuleException;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Subscriber;
use App\Models\User;
use App\Notifications\PaymentRecorded;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * A payment (cash / transfer / wallet). Received in the base currency or the other one at the stored rate,
 * posted to the ledger and applied to the oldest unpaid bills. Idempotent by client_uuid.
 */
class RecordPayment
{
    public function __construct(private PostEntry $ledger, private AllocatePayments $allocate, private CloseSession $sessions, private CompleteServiceOrder $orders) {}

    public function handle(
        Subscriber $subscriber,
        int $receivedAmountMinor,
        PaymentMethod $method,
        User $by,
        ?Currency $receivedCurrency = null,
        ?CarbonInterface $paidAt = null,
        ?string $clientUuid = null,
        ?string $reference = null,
        ?string $notes = null,
        ?string $rate = null,
    ): Payment {
        if ($clientUuid && ($existing = Payment::query()->where('client_uuid', $clientUuid)->first())) {
            if ((int) $existing->subscriber_id !== (int) $subscriber->id) {
                throw new BusinessRuleException(__('muwalledi.errors.uuid_conflict'), 'client_uuid');
            }

            return $existing;
        }
        if ($receivedAmountMinor <= 0) {
            throw new BusinessRuleException(__('muwalledi.errors.amount_positive'), 'amount_minor');
        }
        $paidAt ??= now();
        if ($paidAt->isAfter(now()->addMinutes(10))) {
            throw new BusinessRuleException(__('muwalledi.errors.date_future'), 'paid_at');
        }

        $base = Setting::currency();
        $receivedCurrency ??= $base;
        $rate = $receivedCurrency === $base ? null : ($rate ?? (string) Setting::get('usd_rate'));
        $amount = $receivedCurrency === $base ? $receivedAmountMinor : Money::convert($receivedAmountMinor, $receivedCurrency, $base, (string) $rate);

        return DB::transaction(function () use ($subscriber, $receivedAmountMinor, $method, $by, $receivedCurrency, $paidAt, $clientUuid, $reference, $notes, $rate, $amount, $base) {
            $payment = Payment::query()->create([
                'receipt_no' => 'TMP-'.bin2hex(random_bytes(6)),
                'subscriber_id' => $subscriber->id,
                'amount_minor' => $amount,
                'currency' => $base,
                'received_currency' => $receivedCurrency,
                'received_amount_minor' => $receivedAmountMinor,
                'exchange_rate' => $rate,
                'method' => $method,
                'reference' => $reference,
                'collector_id' => $by->isCollector() ? $by->id : null,
                'recorded_by' => $by->id,
                'paid_at' => $paidAt,
                'client_uuid' => $clientUuid,
                'notes' => $notes,
            ]);
            $payment->receipt_no = sprintf('R%s-%06d', $paidAt->format('y'), $payment->id);
            $payment->saveQuietly();

            $this->ledger->handle($subscriber, LedgerType::Payment, -$amount, $payment, __('muwalledi.ledger.payment', ['receipt' => $payment->receipt_no]), $by->id, $paidAt);
            $this->allocate->handle($subscriber);
            $this->sessions->refreshFor($payment);
            $this->orders->cancelPaidDisconnects($subscriber);
            $subscriber->user?->notify(new PaymentRecorded($payment));

            return $payment->refresh();
        });
    }
}
