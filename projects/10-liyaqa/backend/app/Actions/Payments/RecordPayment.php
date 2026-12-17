<?php

namespace App\Actions\Payments;

use App\Enums\Currency;
use App\Enums\PaymentMethod;
use App\Enums\SubscriptionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Cash-first payments (spec §2): amount in minor units + currency, exchange-rate snapshot to ILS,
 * method cash/transfer/wallet, sequential receipt number.
 */
class RecordPayment
{
    public function handle(Subscription $subscription, int $amountMinor, Currency $currency, PaymentMethod $method, ?User $by = null,
        ?string $rate = null, ?CarbonInterface $paidAt = null, ?string $notes = null): Payment
    {
        if ($amountMinor <= 0) {
            throw new BusinessRuleException(__('liyaqa.errors.amount_positive'), 'amount');
        }
        if ($subscription->status === SubscriptionStatus::Cancelled) {
            throw new BusinessRuleException(__('liyaqa.errors.subscription_cancelled'), 'subscription');
        }
        $rate ??= $currency === Currency::ILS ? '1' : (string) Setting::get(strtolower($currency->value).'_to_ils');
        $rate = $currency === Currency::ILS ? '1' : $rate;

        return DB::transaction(function () use ($subscription, $amountMinor, $currency, $method, $by, $rate, $paidAt, $notes) {
            $payment = Payment::create([
                'subscription_id' => $subscription->id,
                'amount_minor' => $amountMinor,
                'currency' => $currency,
                'rate_to_ils' => $rate,
                'amount_ils_minor' => Money::toIlsMinor($amountMinor, $currency, $rate),
                'method' => $method,
                'paid_at' => $paidAt ?? now(),
                'receipt_no' => 'TMP-'.Str::random(12),
                'received_by' => $by?->id,
                'notes' => $notes,
            ]);
            $payment->update(['receipt_no' => self::receiptNo($payment)]);

            return $payment;
        });
    }

    public static function receiptNo(Payment $p): string
    {
        return sprintf('R%s-%06d', $p->paid_at->copy()->setTimezone('Asia/Gaza')->format('y'), $p->id);
    }
}
