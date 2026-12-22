<?php

namespace App\Queries;

use App\Actions\Service\SuggestDisconnections;
use App\Enums\PeriodStatus;
use App\Models\BillingPeriod;
use App\Models\LedgerEntry;
use App\Models\MeterReading;
use App\Models\Payment;
use App\Support\LocalTime;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/** Spec §5 dashboard numbers. */
class DashboardKpis
{
    /** Σ of positive balances (what subscribers owe in total). */
    public function outstanding(): int
    {
        return (int) LedgerEntry::query()->fromSub(
            LedgerEntry::query()->selectRaw('SUM(amount_minor) as b')->groupBy('subscriber_id')->havingRaw('SUM(amount_minor) > 0'), 't'
        )->sum('t.b');
    }

    /** Start of the current Gaza week (Saturday). */
    public function weekStart(): CarbonImmutable
    {
        $today = LocalTime::today();

        return $today->dayOfWeek === CarbonImmutable::SATURDAY ? $today : $today->previous(CarbonImmutable::SATURDAY);
    }

    public function collectedThisWeek(): int
    {
        return (int) Payment::query()->valid()->where('paid_at', '>=', $this->weekStart()->utc())->sum('amount_minor');
    }

    /** Paid ÷ billed for the latest issued/closed period, in percent (null when nothing billed). */
    public function collectionRate(): ?array
    {
        $p = BillingPeriod::query()->whereIn('status', [PeriodStatus::Issued->value, PeriodStatus::Closed->value])
            ->latest('ends_on')->withSum('bills', 'amount_minor')->withSum('bills', 'paid_minor')->first();
        if (! $p || ! $p->bills_sum_amount_minor) {
            return null;
        }

        return ['period' => $p, 'rate' => (int) round($p->bills_sum_paid_minor * 100 / $p->bills_sum_amount_minor)];
    }

    /** The latest issued cycles, newest first. @return Collection<int, array{from:CarbonInterface, to:CarbonInterface, billed:int, paid:int, rate:int}> */
    public function recentCycles(int $limit = 6): Collection
    {
        return BillingPeriod::query()->whereIn('status', [PeriodStatus::Issued->value, PeriodStatus::Closed->value])
            ->latest('ends_on')->limit($limit)->withSum('bills', 'amount_minor')->withSum('bills', 'paid_minor')->get()
            ->filter(fn (BillingPeriod $p) => $p->bills_sum_amount_minor > 0)
            ->map(fn (BillingPeriod $p) => ['from' => $p->starts_on, 'to' => $p->ends_on, 'billed' => (int) $p->bills_sum_amount_minor, 'paid' => (int) $p->bills_sum_paid_minor,
                'rate' => (int) round($p->bills_sum_paid_minor * 100 / $p->bills_sum_amount_minor)])->values();
    }

    public function anomaliesToReview(): int
    {
        return MeterReading::query()->needsReview()->count();
    }

    public function disconnectSuggestions(): int
    {
        return app(SuggestDisconnections::class)->query()->count();
    }

    /** Cost per kWh vs average metered sale price over the last 4 weeks. */
    public function costVsSale(): array
    {
        $to = LocalTime::today()->toDateString();
        $from = LocalTime::today()->subDays(27)->toDateString();
        $t = app(ProfitReport::class)->run($from, $to)['totals'];

        return ['cost' => $t['cost_per_kwh_minor'], 'sale' => $t['sale_per_kwh_minor'], 'margin' => $t['margin_minor'], 'from' => $from, 'to' => $to];
    }
}
