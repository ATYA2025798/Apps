<?php

namespace App\Queries;

use App\Enums\OrderStatus;
use App\Models\Driver;
use App\Models\DriverSettlement;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\Zone;
use App\Support\Clock;
use Illuminate\Support\Collection;

/** Period reports by driver, merchant and zone (spec §5 "Reports"). Dates are business dates (Asia/Gaza). */
final class Reports
{
    /** @var Collection<int, Order> */
    private Collection $orders;

    public function __construct(public readonly string $from, public readonly string $to)
    {
        $this->orders = Order::query()
            ->where('created_at', '>=', Clock::at($from, '00:00'))
            ->where('created_at', '<', Clock::at($to, '00:00')->addDay())
            ->get(['id', 'merchant_id', 'driver_id', 'zone_id', 'status', 'attempts', 'cod_amount', 'delivery_fee', 'fee_payer',
                'collected_amount', 'return_fee', 'driver_commission', 'assigned_at', 'delivered_at']);
    }

    /** @return list<array<string, mixed>> */
    public function byDriver(): array
    {
        $shortages = DriverSettlement::query()->whereBetween('date', [$this->from, $this->to])->whereNotNull('difference')
            ->selectRaw('driver_id, sum(difference) as diff')->groupBy('driver_id')->pluck('diff', 'driver_id');

        // From the history, not from the order: a failed order given to another driver keeps its attempts, and they are not his.
        $failed = OrderEvent::query()->where('status', OrderStatus::Failed)
            ->whereIn('order_id', Order::query()->select('id')->where('created_at', '>=', Clock::at($this->from, '00:00'))
                ->where('created_at', '<', Clock::at($this->to, '00:00')->addDay()))
            ->selectRaw('driver_id, count(*) as n')->groupBy('driver_id')->pluck('n', 'driver_id');

        return Driver::query()->orderBy('name')->get()->map(function (Driver $d) use ($shortages, $failed) {
            $o = $this->orders->where('driver_id', $d->id);

            return [
                'name' => $d->name,
                'delivered' => $o->where('status', OrderStatus::Delivered)->count(),
                'failed_attempts' => (int) ($failed[$d->id] ?? 0),
                'returned' => $o->where('status', OrderStatus::Returned)->count(),
                'collected' => (int) $o->sum('collected_amount'),
                'commission' => (int) $o->whereIn('status', [OrderStatus::Delivered, OrderStatus::Returned])->sum('driver_commission'),
                'avg_minutes' => self::avgMinutes($o),
                'difference' => (int) ($shortages[$d->id] ?? 0),
            ];
        })->filter(fn ($r) => $r['delivered'] + $r['returned'] + $r['failed_attempts'] > 0)->values()->all();
    }

    /** @return list<array<string, mixed>> */
    public function byMerchant(): array
    {
        return Merchant::query()->orderBy('name')->get()->map(function (Merchant $m) {
            $o = $this->orders->where('merchant_id', $m->id);
            $final = $o->whereIn('status', [OrderStatus::Delivered, OrderStatus::Returned]);

            return [
                'name' => $m->name,
                'orders' => $o->count(),
                'delivered' => $o->where('status', OrderStatus::Delivered)->count(),
                'returned' => $o->where('status', OrderStatus::Returned)->count(),
                'cod' => (int) $o->where('status', OrderStatus::Delivered)->sum('cod_amount'),
                'company_revenue' => (int) $final->sum(fn (Order $x) => $x->companyCharge()),
                'net' => (int) $final->sum(fn (Order $x) => $x->merchantNet()),
            ];
        })->filter(fn ($r) => $r['orders'] > 0)->values()->all();
    }

    /** @return list<array<string, mixed>> */
    public function byZone(): array
    {
        return Zone::query()->orderBy('name')->get()->map(function (Zone $z) {
            $o = $this->orders->where('zone_id', $z->id);
            $delivered = $o->where('status', OrderStatus::Delivered)->count();
            $attempts = $delivered + (int) $o->sum('attempts');

            return [
                'name' => $z->name,
                'orders' => $o->count(),
                'delivered' => $delivered,
                'success' => $attempts ? round($delivered * 100 / $attempts, 1) : null,
                'avg_minutes' => self::avgMinutes($o),
            ];
        })->filter(fn ($r) => $r['orders'] > 0)->values()->all();
    }

    /** @return array{orders: int, delivered: int, returned: int, revenue: int, commission: int} */
    public function totals(): array
    {
        $final = $this->orders->whereIn('status', [OrderStatus::Delivered, OrderStatus::Returned]);

        return [
            'orders' => $this->orders->count(),
            'delivered' => $this->orders->where('status', OrderStatus::Delivered)->count(),
            'returned' => $this->orders->where('status', OrderStatus::Returned)->count(),
            'revenue' => (int) $final->sum(fn (Order $x) => $x->companyCharge()),
            'commission' => (int) $final->sum('driver_commission'),
        ];
    }

    /** @param Collection<int, Order> $o */
    private static function avgMinutes(Collection $o): ?int
    {
        $d = $o->where('status', OrderStatus::Delivered)->filter(fn (Order $x) => $x->assigned_at && $x->delivered_at);

        return $d->isEmpty() ? null : (int) round($d->avg(fn (Order $x) => $x->assigned_at->diffInMinutes($x->delivered_at, true)));
    }
}
