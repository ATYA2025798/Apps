<?php

namespace App\Queries;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Support\Clock;
use Illuminate\Database\Eloquent\Builder;

/**
 * Where every open order stands right now, the way the home page draws it: waiting parcels, the vehicles that carry
 * the others, what was delivered today, and the failed ones that still wait for a decision (whatever their date).
 */
final class StreetNow
{
    public function __construct(private readonly User $user) {}

    /** @return Builder<Order> */
    private function orders(): Builder
    {
        return Order::query()->visibleTo($this->user);
    }

    /**
     * @return array{new: int, assigned: list<array{0: string, 1: int}>, picked_up: list<array{0: string, 1: int}>,
     *     on_the_way: list<array{0: string, 1: int}>, delivered: int, failed: int} [vehicle type, orders on it] per driver
     */
    public function scene(): array
    {
        $carried = $this->orders()->join('drivers', 'drivers.id', '=', 'orders.driver_id')
            ->whereIn('orders.status', [OrderStatus::Assigned, OrderStatus::PickedUp, OrderStatus::OnTheWay])
            ->groupBy('orders.status', 'orders.driver_id', 'drivers.vehicle_type')->orderBy('orders.driver_id')->toBase()
            ->selectRaw('orders.status, drivers.vehicle_type, count(*) as c')->get()->groupBy('status');
        $vehicles = fn (OrderStatus $s): array => $carried->get($s->value, collect())
            ->map(fn (object $r) => [(string) $r->vehicle_type, (int) $r->c])->values()->all();

        return [
            'new' => $this->orders()->where('orders.status', OrderStatus::New)->count(),
            'assigned' => $vehicles(OrderStatus::Assigned),
            'picked_up' => $vehicles(OrderStatus::PickedUp),
            'on_the_way' => $vehicles(OrderStatus::OnTheWay),
            'delivered' => $this->orders()->where('orders.status', OrderStatus::Delivered)
                ->where('orders.delivered_at', '>=', Clock::at(Clock::today(), '00:00'))->count(),
            'failed' => $this->orders()->where('orders.status', OrderStatus::Failed)->count(),
        ];
    }

    /** The order that has waited longest for a driver. */
    public function oldestWaiting(): ?Order
    {
        return $this->orders()->where('status', OrderStatus::New)->oldest()->first();
    }
}
