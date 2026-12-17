<?php

namespace App\Queries;

use App\Models\Bill;
use App\Models\Expense;
use App\Models\FuelLog;
use App\Models\PowerSource;
use Illuminate\Support\Facades\DB;

/**
 * Spec §3 «تكلفة الكيلوواط»: per power source and date range —
 * cost = fuel + direct expenses + share of shared expenses (power_source_id null, split by billed kWh, else by revenue);
 * cost per kWh = cost ÷ billed kWh; margin = revenue − cost.
 * Revenue / kWh come from bills whose period ends inside [from, to].
 */
class ProfitReport
{
    /**
     * @return array{rows: list<array<string, mixed>>, totals: array<string, mixed>, shared_expenses_minor:int}
     */
    public function run(string $from, string $to): array
    {
        $billing = Bill::query()
            ->join('billing_periods as p', 'p.id', '=', 'bills.billing_period_id')
            ->join('subscribers as s', 's.id', '=', 'bills.subscriber_id')
            ->join('lines as l', 'l.id', '=', 's.line_id')
            ->whereDate('p.ends_on', '>=', $from)->whereDate('p.ends_on', '<=', $to)
            ->groupBy('l.power_source_id')
            ->select('l.power_source_id',
                DB::raw('SUM(bills.amount_minor) as revenue'),
                DB::raw('SUM(CASE WHEN bills.consumption_kwh IS NULL THEN 0 ELSE bills.consumption_kwh END) as kwh'),
                DB::raw("SUM(CASE WHEN bills.billing_type = 'metered' THEN bills.amount_minor ELSE 0 END) as metered_revenue"),
                DB::raw('SUM(bills.paid_minor) as collected'))
            ->get()->keyBy('power_source_id');

        $fuel = FuelLog::query()->whereDate('logged_on', '>=', $from)->whereDate('logged_on', '<=', $to)->groupBy('power_source_id')
            ->select('power_source_id', DB::raw('SUM(total_minor) as cost'), DB::raw('SUM(liters) as liters'),
                DB::raw('SUM(CASE WHEN kwh_produced IS NULL THEN 0 ELSE kwh_produced END) as produced'))
            ->get()->keyBy('power_source_id');
        $direct = Expense::query()->whereDate('spent_on', '>=', $from)->whereDate('spent_on', '<=', $to)->whereNotNull('power_source_id')
            ->groupBy('power_source_id')->select('power_source_id', DB::raw('SUM(amount_minor) as cost'))->get()->keyBy('power_source_id');
        $shared = (int) Expense::query()->whereDate('spent_on', '>=', $from)->whereDate('spent_on', '<=', $to)->whereNull('power_source_id')->sum('amount_minor');

        $sources = PowerSource::withTrashed()->orderBy('id')->get();
        $totalKwh = (int) $billing->sum('kwh');
        $totalRevenue = (int) $billing->sum('revenue');

        $rows = [];
        $sharedLeft = $shared;
        $n = $sources->count();
        foreach ($sources->values() as $i => $source) {
            $b = $billing->get($source->id);
            $kwh = (int) ($b->kwh ?? 0);
            $revenue = (int) ($b->revenue ?? 0);
            $fuelCost = (int) ($fuel->get($source->id)->cost ?? 0);
            $directCost = (int) ($direct->get($source->id)->cost ?? 0);

            // Split shared expenses by kWh share (fallback revenue share, then equally); the last row takes the rounding rest.
            if ($i === $n - 1) {
                $sharedPart = $sharedLeft;
            } elseif ($totalKwh > 0) {
                $sharedPart = intdiv($shared * $kwh, $totalKwh);
            } elseif ($totalRevenue > 0) {
                $sharedPart = intdiv($shared * $revenue, $totalRevenue);
            } else {
                $sharedPart = intdiv($shared, max(1, $n));
            }
            $sharedLeft -= $sharedPart;

            $cost = $fuelCost + $directCost + $sharedPart;
            $rows[] = [
                'power_source_id' => $source->id,
                'name' => $source->name,
                'type' => $source->type->value,
                'revenue_minor' => $revenue,
                'collected_minor' => (int) ($b->collected ?? 0),
                'kwh_billed' => $kwh,
                'kwh_produced' => (int) ($fuel->get($source->id)->produced ?? 0),
                'liters' => (int) ($fuel->get($source->id)->liters ?? 0),
                'fuel_minor' => $fuelCost,
                'expenses_minor' => $directCost + $sharedPart,
                'cost_minor' => $cost,
                'cost_per_kwh_minor' => $kwh > 0 ? intdiv($cost + intdiv($kwh, 2), $kwh) : null,
                'sale_per_kwh_minor' => $kwh > 0 ? intdiv((int) ($b->metered_revenue ?? 0) + intdiv($kwh, 2), $kwh) : null,
                'margin_minor' => $revenue - $cost,
            ];
        }

        $sum = fn (string $k) => array_sum(array_column($rows, $k));
        $cost = $sum('cost_minor');
        $kwh = $sum('kwh_billed');
        $metered = (int) $billing->sum('metered_revenue');

        return [
            'rows' => $rows,
            'shared_expenses_minor' => $shared,
            'totals' => [
                'revenue_minor' => $sum('revenue_minor'),
                'collected_minor' => $sum('collected_minor'),
                'kwh_billed' => $kwh,
                'fuel_minor' => $sum('fuel_minor'),
                'expenses_minor' => $sum('expenses_minor'),
                'cost_minor' => $cost,
                'cost_per_kwh_minor' => $kwh > 0 ? intdiv($cost + intdiv($kwh, 2), $kwh) : null,
                'sale_per_kwh_minor' => $kwh > 0 ? intdiv($metered + intdiv($kwh, 2), $kwh) : null,
                'margin_minor' => $sum('revenue_minor') - $cost,
            ],
        ];
    }

    /** @return list<array{line:string, source:string, kwh:int, revenue_minor:int, subscribers:int}> */
    public function consumptionByLine(string $from, string $to): array
    {
        return Bill::query()
            ->join('billing_periods as p', 'p.id', '=', 'bills.billing_period_id')
            ->join('subscribers as s', 's.id', '=', 'bills.subscriber_id')
            ->join('lines as l', 'l.id', '=', 's.line_id')
            ->join('power_sources as ps', 'ps.id', '=', 'l.power_source_id')
            ->whereDate('p.ends_on', '>=', $from)->whereDate('p.ends_on', '<=', $to)
            ->groupBy('l.id', 'l.name', 'ps.name')
            ->orderBy('l.id')
            ->get(['l.name as line', 'ps.name as source',
                DB::raw('SUM(CASE WHEN bills.consumption_kwh IS NULL THEN 0 ELSE bills.consumption_kwh END) as kwh'),
                DB::raw('SUM(bills.amount_minor) as revenue_minor'),
                DB::raw('COUNT(DISTINCT bills.subscriber_id) as subscribers')])
            ->map(fn ($r) => ['line' => $r->line, 'source' => $r->source, 'kwh' => (int) $r->kwh, 'revenue_minor' => (int) $r->revenue_minor, 'subscribers' => (int) $r->subscribers])
            ->all();
    }
}
