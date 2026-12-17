<?php

namespace App\Queries;

use App\Enums\LedgerType;
use App\Models\LedgerEntry;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Sales/profit figures for a shop over a local (Asia/Gaza) date range.
 * Profit = Σ (sale price − purchase cost at sale time) × qty, minus discounts (discount reduces revenue).
 */
final class SalesReport
{
    public const TZ = 'Asia/Gaza';

    /** @return array{0: Carbon, 1: Carbon} UTC bounds of [from 00:00, to 24:00) local */
    public static function bounds(string $from, string $to): array
    {
        return [
            Carbon::parse($from, self::TZ)->startOfDay()->utc(),
            Carbon::parse($to, self::TZ)->addDay()->startOfDay()->utc(),
        ];
    }

    /** @return array<string, mixed> */
    public function summary(int $shopId, string $from, string $to): array
    {
        [$a, $b] = self::bounds($from, $to);
        $sales = Sale::query()->where('shop_id', $shopId)->where('sold_at', '>=', $a)->where('sold_at', '<', $b);
        $row = (clone $sales)->selectRaw('COUNT(*) as n, COALESCE(SUM(total_minor),0) as revenue, COALESCE(SUM(cost_minor),0) as cost,
            COALESCE(SUM(discount_minor),0) as discount, COALESCE(SUM(paid_cash_minor),0) as cash,
            COALESCE(SUM(paid_app_minor),0) as app, COALESCE(SUM(debt_minor),0) as debt')->first();
        $collected = -(int) LedgerEntry::query()->where('shop_id', $shopId)->where('type', LedgerType::Payment->value)
            ->where('occurred_at', '>=', $a)->where('occurred_at', '<', $b)->sum('amount_minor');

        return [
            'from' => $from,
            'to' => $to,
            'sales_count' => (int) $row->n,
            'revenue_minor' => (int) $row->revenue,
            'cost_minor' => (int) $row->cost,
            'profit_minor' => (int) $row->revenue - (int) $row->cost,
            'discount_minor' => (int) $row->discount,
            'cash_minor' => (int) $row->cash,
            'app_minor' => (int) $row->app,
            'debt_minor' => (int) $row->debt,
            'debt_collected_minor' => $collected,
            'average_sale_minor' => $row->n > 0 ? intdiv((int) $row->revenue, (int) $row->n) : 0,
        ];
    }

    /** @return list<array{product_id: int, name: string, qty_milli: int, revenue_minor: int, profit_minor: int}> */
    public function topProducts(int $shopId, string $from, string $to, int $limit = 10): array
    {
        [$a, $b] = self::bounds($from, $to);

        return SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.shop_id', $shopId)->where('sales.sold_at', '>=', $a)->where('sales.sold_at', '<', $b)
            ->groupBy('sale_items.product_id')
            ->selectRaw('sale_items.product_id, MAX(sale_items.name) as name, SUM(sale_items.qty_milli) as qty_milli,
                SUM(sale_items.line_total_minor) as revenue_minor, SUM(sale_items.line_total_minor - sale_items.line_cost_minor) as profit_minor')
            ->orderByDesc('revenue_minor')->limit($limit)->get()
            ->map(fn ($r) => [
                'product_id' => (int) $r->product_id, 'name' => (string) $r->name, 'qty_milli' => (int) $r->qty_milli,
                'revenue_minor' => (int) $r->revenue_minor, 'profit_minor' => (int) $r->profit_minor,
            ])->all();
    }

    /** Per local day within the range. @return list<array{date: string, sales_count: int, revenue_minor: int, profit_minor: int}> */
    public function byDay(int $shopId, string $from, string $to): array
    {
        $out = [];
        $rows = $this->rowsByLocalDate($shopId, $from, $to);
        for ($d = Carbon::parse($from); $d->lte(Carbon::parse($to)); $d->addDay()) {
            $k = $d->toDateString();
            $r = $rows[$k] ?? ['n' => 0, 'revenue' => 0, 'cost' => 0];
            $out[] = ['date' => $k, 'sales_count' => $r['n'], 'revenue_minor' => $r['revenue'], 'profit_minor' => $r['revenue'] - $r['cost']];
        }

        return $out;
    }

    /** Sales count per local hour of day (0–23) — shows the evening peak. @return array<int, int> */
    public function byHour(int $shopId, string $from, string $to): array
    {
        [$a, $b] = self::bounds($from, $to);
        $hours = array_fill(0, 24, 0);
        Sale::query()->where('shop_id', $shopId)->where('sold_at', '>=', $a)->where('sold_at', '<', $b)
            ->pluck('sold_at')->each(function ($t) use (&$hours) {
                $hours[(int) Carbon::parse($t)->setTimezone(self::TZ)->format('G')]++;
            });

        return $hours;
    }

    /** @return array<string, array{n: int, revenue: int, cost: int}> */
    private function rowsByLocalDate(int $shopId, string $from, string $to): array
    {
        [$a, $b] = self::bounds($from, $to);
        $out = [];
        // Grouping is done in PHP so the Asia/Gaza day boundary is exact on both SQLite and MySQL.
        Sale::query()->where('shop_id', $shopId)->where('sold_at', '>=', $a)->where('sold_at', '<', $b)
            ->select(['sold_at', 'total_minor', 'cost_minor'])->orderBy('id')
            ->chunk(2000, function ($chunk) use (&$out) {
                foreach ($chunk as $s) {
                    $k = $s->sold_at->copy()->setTimezone(self::TZ)->toDateString();
                    $out[$k] ??= ['n' => 0, 'revenue' => 0, 'cost' => 0];
                    $out[$k]['n']++;
                    $out[$k]['revenue'] += $s->total_minor;
                    $out[$k]['cost'] += $s->cost_minor;
                }
            });

        return $out;
    }

    public function outstandingDebtMinor(int $shopId): int
    {
        // Σ of positive balances only (customers in credit don't offset others' debts).
        return (int) DB::query()->fromSub(
            LedgerEntry::query()->where('shop_id', $shopId)->groupBy('customer_id')
                ->selectRaw('customer_id, SUM(amount_minor) as bal'), 'b')
            ->where('bal', '>', 0)->sum('bal');
    }
}
