<?php

namespace App\Actions\Orders;

use App\Actions\Drivers\SyncDriverStatus;
use App\Enums\DriverStatus;
use App\Enums\OrderStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Driver;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Dispatcher assigns (or re-assigns) an order to a driver.
 * Allowed from: new, assigned (another driver), failed (next attempt). The driver must be active and not offline.
 */
class AssignOrder
{
    use RecordsEvents;

    public function __construct(private SyncDriverStatus $sync) {}

    public function handle(Order $order, Driver $driver, User $actor): Order
    {
        if (! in_array($order->status, [OrderStatus::New, OrderStatus::Assigned, OrderStatus::Failed], true)) {
            throw new BusinessRuleException(__('wassel.errors.cannot_assign', ['status' => $order->status->label()]), 'status');
        }
        if (! $driver->is_active || $driver->status === DriverStatus::Offline) {
            throw new BusinessRuleException(__('wassel.errors.driver_offline', ['name' => $driver->name]), 'driver_id');
        }
        if ($order->status === OrderStatus::Assigned && $order->driver_id === $driver->id) {
            return $order;
        }

        return DB::transaction(function () use ($order, $driver, $actor) {
            $previous = $order->driver;
            $order->driver_id = $driver->id;
            $order->failure_reason = null;
            $this->moveTo($order, OrderStatus::Assigned, $actor);
            $this->sync->handle($driver);
            if ($previous && $previous->id !== $driver->id) {
                $this->sync->handle($previous);
            }

            return $order->refresh();
        });
    }
}
