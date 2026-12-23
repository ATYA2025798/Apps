<?php

namespace App\Actions\Orders;

use App\Actions\Drivers\SyncDriverStatus;
use App\Enums\OrderStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Order;
use App\Models\User;
use App\Notifications\OrderUnassigned;
use Illuminate\Support\Facades\DB;

/** Dispatcher takes an assigned (not yet picked up) order back to "new". */
class UnassignOrder
{
    use RecordsEvents;

    public function __construct(private SyncDriverStatus $sync) {}

    public function handle(Order $order, User $actor): Order
    {
        if ($order->status !== OrderStatus::Assigned) {
            throw new BusinessRuleException(__('wassel.errors.cannot_unassign'), 'status');
        }

        return DB::transaction(function () use ($order, $actor) {
            $driver = $order->driver;
            $this->moveTo($order, OrderStatus::New, $actor, ['note' => __('wassel.events.unassigned', ['name' => $driver?->name])]);
            $order->driver_id = null;
            $order->assigned_at = null;
            $order->save();
            if ($driver) {
                $this->sync->handle($driver);
                $driver->user?->notify(new OrderUnassigned($order));
            }

            return $order->refresh();
        });
    }
}
