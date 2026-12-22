<?php

namespace App\Actions\Settlements;

use App\Enums\DriverSettlementStatus;
use App\Enums\OrderStatus;
use App\Models\Driver;
use App\Models\DriverSettlement;
use App\Models\Order;
use App\Support\Clock;

/**
 * The driver's cash custody (عهدة) — spec §3 "التسوية اليومية للسائق":
 * every delivered order adds its collected cash to the driver's open settlement; returned orders add only
 * the commission on the return fee. expected handover = collected − commission.
 */
class DriverCustody
{
    /** The driver's open settlement, created on demand (dated with today's business date). */
    public function open(Driver $driver): DriverSettlement
    {
        $open = DriverSettlement::query()->where('driver_id', $driver->id)
            ->where('status', DriverSettlementStatus::Open)->lockForUpdate()->latest('id')->first();
        if ($open) {
            return $open;
        }
        $s = new DriverSettlement(['driver_id' => $driver->id, 'date' => Clock::today()]);
        $s->status = DriverSettlementStatus::Open;
        $s->save();

        return $s;
    }

    /** Put a final (delivered / returned) order into its driver's open settlement. */
    public function attach(Order $order): void
    {
        if (! $order->driver_id || ! $order->status->isFinal() || $order->driver_settlement_id) {
            return;
        }
        $settlement = $this->alreadyHandedOver($order) ?? $this->open($order->driver);
        $order->driver_settlement_id = $settlement->id;
        $order->saveQuietly();
        $this->recalculate($settlement);
    }

    /**
     * A delivery made offline can reach the server after the driver already handed over all his cash. The dispatcher
     * then recorded a surplus; if that surplus covers this order, its cash is in that settlement: asking the driver
     * for it again in a new custody would make him pay twice.
     */
    private function alreadyHandedOver(Order $order): ?DriverSettlement
    {
        $due = (int) $order->collected_amount - (int) $order->driver_commission;
        if ($order->status !== OrderStatus::Delivered || $due <= 0) {
            return null;
        }

        return DriverSettlement::query()->where('driver_id', $order->driver_id)
            ->where('status', DriverSettlementStatus::Closed)
            ->where('closed_at', '>', $order->delivered_at)
            ->where('difference', '>=', $due)
            ->orderBy('closed_at')->lockForUpdate()->first();
    }

    /** Recompute the stored totals from the settlement's orders. */
    public function recalculate(DriverSettlement $s): DriverSettlement
    {
        $orders = Order::query()->where('driver_settlement_id', $s->id)
            ->whereIn('status', [OrderStatus::Delivered, OrderStatus::Returned])->get();
        $totals = self::totals($orders->all());
        $s->forceFill([
            'orders_count' => $totals['orders'],
            'collected_total' => $totals['collected'],
            'fees_total' => $totals['fees'],
            'driver_commission' => $totals['commission'],
            'expected_handover' => $totals['expected'],
        ]);
        if ($s->received_amount !== null) {
            $s->difference = $s->received_amount - $s->expected_handover;
        }
        $s->save();

        return $s;
    }

    /**
     * Pure arithmetic used by the settlement and covered by unit tests.
     *
     * @param  list<Order>  $orders
     * @return array{orders: int, delivered: int, returned: int, collected: int, fees: int, commission: int, expected: int}
     */
    public static function totals(array $orders): array
    {
        $t = ['orders' => 0, 'delivered' => 0, 'returned' => 0, 'collected' => 0, 'fees' => 0, 'commission' => 0, 'expected' => 0];
        foreach ($orders as $o) {
            if (! $o->status->isFinal()) {
                continue;
            }
            $t['orders']++;
            $t[$o->status === OrderStatus::Delivered ? 'delivered' : 'returned']++;
            $t['collected'] += (int) $o->collected_amount;
            $t['fees'] += $o->companyCharge();
            $t['commission'] += $o->driver_commission;
        }
        $t['expected'] = $t['collected'] - $t['commission'];

        return $t;
    }

    /**
     * What the driver app shows in "عهدتي اليوم": the open custody + what was already handed over today.
     *
     * @return array<string, mixed>
     */
    public function summary(Driver $driver): array
    {
        $open = $driver->openSettlement()->first();
        $today = Clock::today();
        $closedToday = DriverSettlement::query()->where('driver_id', $driver->id)
            ->where('status', DriverSettlementStatus::Closed)
            ->where('closed_at', '>=', Clock::at($today, '00:00'))->orderBy('closed_at')->get();

        return [
            'open' => $open,
            'closed_today' => $closedToday,
            'active_orders' => $driver->activeOrders()->count(),
            'cash_on_hand' => $open?->collected_total ?? 0,
            'to_hand_over' => $open?->expected_handover ?? 0,
            'commission' => $open?->driver_commission ?? 0,
        ];
    }
}
