<?php

namespace App\Actions\Orders;

use App\Actions\Drivers\SyncDriverStatus;
use App\Enums\OrderStatus;
use App\Events\OrderChanged;
use App\Exceptions\BusinessRuleException;
use App\Models\Order;
use App\Notifications\OrderCancelled;
use Illuminate\Support\Facades\DB;

/** Cancels an order nobody picked up yet: frees its driver, and the board and the customer's page learn about it. */
class CancelOrder
{
    public function __construct(private SyncDriverStatus $sync) {}

    public function handle(Order $order): Order
    {
        return DB::transaction(function () use ($order) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            if (! in_array($order->status, [OrderStatus::New, OrderStatus::Assigned], true)) {
                throw new BusinessRuleException(__('wassel.errors.cannot_cancel', ['status' => $order->status->label()]), 'status');
            }
            $order->delete();
            if ($order->driver) {
                $this->sync->handle($order->driver);
                $order->driver->user?->notify(new OrderCancelled($order));
            }
            OrderChanged::dispatch($order);

            return $order;
        });
    }
}
