<?php

namespace App\Actions\Billing;

use App\Actions\Ledger\AllocatePayments;
use App\Actions\Ledger\PostEntry;
use App\Enums\BillingType;
use App\Enums\BillStatus;
use App\Enums\LedgerType;
use App\Enums\PeriodStatus;
use App\Enums\ServiceOrderStatus;
use App\Enums\ServiceOrderType;
use App\Enums\SubscriberStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Bill;
use App\Models\BillingPeriod;
use App\Models\MeterReading;
use App\Models\Setting;
use App\Models\Subscriber;
use App\Models\User;
use App\Notifications\BillIssued;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Spec §3 «الفاتورة»: one bill per active subscriber for the period —
 * metered = Σ consumption of the period's readings × the kWh tariff in force at the period end;
 * ampere = contracted amperes × ampere price; flat = flat amount.
 * Metered subscribers who are cut off still pay for the power used before the cut, also when that reading synced late;
 * cut during or after the period without any reading → reported as missing. Already off → skipped.
 * Readings that reached the server after their period was closed are billed with the next one (see unbilledSince).
 * Metered subscribers without a reading in the period, and subscribers without a tariff, are skipped and reported.
 * Can be re-run while the period is not closed: it only bills subscribers that have no bill yet (late readings).
 *
 * @return array{issued:int, total_minor:int, missing_readings:list<string>, missing_tariffs:list<string>, above_cap:bool, cap_minor:int}
 */
class IssuePeriod
{
    public function __construct(private ResolveTariff $tariffs, private PostEntry $ledger, private AllocatePayments $allocate) {}

    public function handle(BillingPeriod $period, User $by): array
    {
        if (! $by->isStaff()) {
            throw new BusinessRuleException(__('muwalledi.errors.staff_only'));
        }
        if ($period->status === PeriodStatus::Closed) {
            throw new BusinessRuleException(__('muwalledi.errors.period_closed'), 'billing_period_id');
        }

        $from = $period->startsAtUtc();
        $cap = Setting::int('official_cap_per_kwh');
        $dueDays = Setting::int('due_days');
        $currency = Setting::currency();
        $report = ['issued' => 0, 'total_minor' => 0, 'missing_readings' => [], 'missing_tariffs' => [], 'above_cap' => false, 'cap_minor' => $cap];

        $alreadyBilled = Bill::query()->where('billing_period_id', $period->id)->pluck('subscriber_id')->flip();

        Subscriber::query()
            ->where(fn ($q) => $q->where('status', SubscriberStatus::Active->value)
                ->orWhere(fn ($w) => $w->where('status', SubscriberStatus::Disconnected->value)
                    ->where('billing_type', BillingType::Metered->value)))
            ->withExists(['serviceOrders as cut_since_start' => fn ($o) => $o->where('type', ServiceOrderType::Disconnect->value)
                ->where('status', ServiceOrderStatus::Done->value)->where('done_at', '>=', $from)])
            ->with(['activeMeter', 'user'])->orderBy('id')
            ->chunkById(200, function ($subscribers) use ($period, $by, $cap, $dueDays, $currency, &$report, $alreadyBilled) {
                foreach ($subscribers as $subscriber) {
                    if ($alreadyBilled->has($subscriber->id)) {
                        continue;
                    }
                    $readings = $subscriber->billing_type === BillingType::Metered ? $this->readingsToBill($subscriber, $period) : null;
                    if ($subscriber->status === SubscriberStatus::Disconnected && $readings->sum('consumption') <= 0) {
                        if ($readings->isEmpty() && $subscriber->cut_since_start) {
                            $report['missing_readings'][] = $subscriber->account_no;
                        }

                        continue;
                    }
                    $tariff = $this->tariffs->handle($subscriber->billing_type, $subscriber->category, $period->type, $period->ends_on);
                    if (! $tariff) {
                        $report['missing_tariffs'][] = $subscriber->account_no;

                        continue;
                    }

                    $line = ['previous_reading' => null, 'current_reading' => null, 'consumption_kwh' => null, 'amperes' => null];
                    switch ($subscriber->billing_type) {
                        case BillingType::Metered:
                            if ($readings->isEmpty()) {
                                $report['missing_readings'][] = $subscriber->account_no;

                                continue 2;
                            }
                            $kwh = (int) $readings->sum('consumption');
                            $first = $readings->first();
                            $line['previous_reading'] = $first->value - $first->consumption >= 0 ? $first->value - $first->consumption : null;
                            $line['current_reading'] = $readings->last()->value;
                            $line['consumption_kwh'] = $kwh;
                            $amount = $kwh * $tariff->price_minor;
                            break;
                        case BillingType::Ampere:
                            $line['amperes'] = (int) $subscriber->contracted_amperes;
                            $amount = $line['amperes'] * $tariff->price_minor;
                            break;
                        default:
                            $amount = $tariff->price_minor;
                    }

                    $aboveCap = $subscriber->billing_type === BillingType::Metered && $tariff->price_minor > $cap;
                    $report['above_cap'] = $report['above_cap'] || $aboveCap;

                    DB::transaction(function () use ($subscriber, $period, $tariff, $line, $amount, $aboveCap, $dueDays, $currency, $by, &$report) {
                        $previousBalance = $subscriber->balance();
                        $bill = Bill::query()->create($line + [
                            'number' => sprintf('B%05d-%s', $period->id, $subscriber->account_no),
                            'subscriber_id' => $subscriber->id,
                            'billing_period_id' => $period->id,
                            'billing_type' => $subscriber->billing_type,
                            'tariff_id' => $tariff->id,
                            'unit_price_minor' => $tariff->price_minor,
                            'amount_minor' => $amount,
                            'previous_balance_minor' => $previousBalance,
                            'total_minor' => $previousBalance + $amount,
                            'currency' => $currency,
                            'due_date' => $period->ends_on->copy()->addDays($dueDays),
                            'status' => BillStatus::Unpaid,
                            'above_cap' => $aboveCap,
                        ]);
                        $this->ledger->handle($subscriber, LedgerType::Bill, $amount, $bill, __('muwalledi.ledger.bill', ['number' => $bill->number]), $by->id, $period->endsAtUtc());
                        if ($previousBalance < 0) {
                            // Existing credit settles the new bill straight away.
                            $this->allocate->handle($subscriber);
                        }
                        $subscriber->user?->notify(new BillIssued($bill, $period));
                        $report['issued']++;
                        $report['total_minor'] += $amount;
                    });
                }
            });

        $period->update([
            'status' => PeriodStatus::Issued,
            'issued_at' => now(),
            'issued_by' => $by->id,
            'issue_report' => $report,
        ]);

        return $report;
    }

    /** @return Collection<int, MeterReading> */
    private function readingsToBill(Subscriber $subscriber, BillingPeriod $period): Collection
    {
        return MeterReading::query()->where('subscriber_id', $subscriber->id)
            ->whereBetween('read_at', [$this->unbilledSince($subscriber, $period) ?? $period->startsAtUtc(), $period->endsAtUtc()])
            ->orderBy('read_at')->orderBy('id')->get(['meter_id', 'value', 'consumption']);
    }

    /**
     * Start of the closed periods right before this one in which the subscriber got no bill: a reading synced late belongs
     * there, and nobody can bill it any more. Null when the last period was billed, is still open, or he was never billed.
     */
    private function unbilledSince(Subscriber $subscriber, BillingPeriod $period): ?CarbonInterface
    {
        $since = null;
        $earlier = BillingPeriod::query()->where('type', $period->type->value)->whereDate('ends_on', '<', $period->starts_on->toDateString())
            ->withExists(['bills as billed' => fn ($q) => $q->where('subscriber_id', $subscriber->id)])
            ->orderByDesc('ends_on')->limit(12)->get();
        foreach ($earlier as $p) {
            if ($p->billed) {
                return $since;
            }
            if ($p->status !== PeriodStatus::Closed) {
                return null;
            }
            $since = $p->startsAtUtc();
        }

        return null;
    }
}
