<?php

namespace App\Actions\Payments;

use App\Enums\Currency;
use App\Enums\PaymentMethod;
use App\Enums\SubscriptionStatus;
use App\Exceptions\BusinessRuleException;
use App\Filament\Support\Fmt;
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
            // 4000 typed instead of 400, or two people taking the same payment. Notes in another currency rarely match to
            // the agora, so up to one unit of that currency above the balance is accepted.
            /** @var Subscription $locked */
            $locked = Subscription::query()->whereKey($subscription->id)->lockForUpdate()->firstOrFail();
            $ils = fn (int $minor, Currency $c) => Money::toIlsMinor($minor, $c, $c === $currency ? $rate
                : ($c === Currency::ILS ? '1' : (string) Setting::get(strtolower($c->value).'_to_ils')));
            $left = max(0, $locked->balanceMinor());
            if ($currency === $locked->currency ? $amountMinor > $left
                : $ils(max(0, $amountMinor - $currency->minorUnit()), $currency) > $ils($left, $locked->currency)) {
                throw new BusinessRuleException(__('liyaqa.errors.above_balance', ['left' => Fmt::money($left, $locked->currency)]), 'amount');
            }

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
