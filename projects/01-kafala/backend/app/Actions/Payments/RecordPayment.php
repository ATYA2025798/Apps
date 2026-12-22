<?php

namespace App\Actions\Payments;

use App\Enums\Currency;
use App\Enums\SponsorshipStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Payment;
use App\Models\Sponsorship;
use App\Models\User;
use App\Services\ExchangeRateResolver;
use App\Support\Money;
use App\Support\Period;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Flow 3: record a sponsor payment.
 * Rules:
 *  - sponsorship must not be ended;
 *  - one payment per sponsorship per period month;
 *  - period month cannot be before the sponsorship start month (or after its end month);
 *  - the ILS amount is computed with the exchange rate valid on the payment date and the rate is snapshotted;
 *  - a unique receipt number is assigned (R-YYYY-000001). The payment then becomes "due for delivery" for its month.
 */
class RecordPayment
{
    public function __construct(private ExchangeRateResolver $rates) {}

    /** More than double or less than half of what was agreed: usually a zero too many or too few. */
    public function isUnusual(Sponsorship $sponsorship, int $amountMinor, Currency $currency, string $paidAt): bool
    {
        $date = CarbonImmutable::parse($paidAt);
        $ils = fn (int $minor, Currency $c) => Money::toIlsMinor($minor, $c, $this->rates->toIls($c, $date));
        [$paid, $agreed] = $currency === $sponsorship->currency
            ? [$amountMinor, $sponsorship->amount_minor]
            : [$ils($amountMinor, $currency), $ils($sponsorship->amount_minor, $sponsorship->currency)];

        return $paid > $agreed * 2 || $paid * 2 < $agreed;
    }

    /** @param array{sponsorship_id:int, amount_minor:int, currency:string, period_month:string, paid_at:string, method:string, reference?:?string, notes?:?string} $data */
    public function handle(array $data, ?User $by = null): Payment
    {
        return DB::transaction(function () use ($data, $by) {
            /** @var Sponsorship $sponsorship */
            $sponsorship = Sponsorship::query()->lockForUpdate()->findOrFail($data['sponsorship_id']);
            $month = $data['period_month'];

            if (! Period::isValidMonth($month)) {
                throw new BusinessRuleException(__('kafala.errors.invalid_month'), 'period_month');
            }
            if ($sponsorship->status === SponsorshipStatus::Ended) {
                throw new BusinessRuleException(__('kafala.errors.sponsorship_ended'), 'sponsorship_id');
            }
            if ($month < $sponsorship->start_date->format('Y-m') || ($sponsorship->end_date && $month > $sponsorship->end_date->format('Y-m'))) {
                throw new BusinessRuleException(__('kafala.errors.month_outside_sponsorship'), 'period_month');
            }
            if ($data['amount_minor'] <= 0) {
                throw new BusinessRuleException(__('kafala.errors.amount_positive'), 'amount_minor');
            }
            if ($sponsorship->payments()->where('period_month', $month)->exists()) {
                throw new BusinessRuleException(__('kafala.errors.duplicate_payment'), 'period_month');
            }

            $currency = Currency::from($data['currency']);
            $paidAt = CarbonImmutable::parse($data['paid_at']);
            $rate = $this->rates->toIls($currency, $paidAt);

            // A deleted payment still holds this month in the unique index: the correction takes its row over (the old
            // values stay in the activity log) under a new receipt number, because the sponsor may hold the old receipt.
            $deleted = $sponsorship->payments()->onlyTrashed()->where('period_month', $month)->first();
            $payment = $deleted ?? new Payment(['receipt_number' => 'TMP-'.bin2hex(random_bytes(6))]);
            $payment->fill([
                'sponsorship_id' => $sponsorship->id,
                'amount_minor' => $data['amount_minor'],
                'currency' => $currency,
                'exchange_rate' => $rate,
                'amount_ils_minor' => Money::toIlsMinor($data['amount_minor'], $currency, $rate),
                'period_month' => $month,
                'paid_at' => $paidAt->toDateString(),
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'recorded_by' => $by?->id,
                'receipt_path' => null,
            ]);
            if ($deleted) {
                preg_match('/^(.+?-\d{6})(?:-(\d+))?$/', $deleted->receipt_number, $m);
                $payment->receipt_number = ($m[1] ?? $deleted->receipt_number).'-'.((int) ($m[2] ?? 1) + 1);
                $payment->restore();

                return $payment;
            }
            $payment->save();
            $payment->receipt_number = sprintf('R-%s-%06d', $paidAt->format('Y'), $payment->id);
            $payment->save();

            return $payment;
        });
    }
}
