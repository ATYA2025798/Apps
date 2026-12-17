<?php

namespace App\Actions\Orders;

use App\Actions\Drivers\SyncDriverStatus;
use App\Actions\Settlements\DriverCustody;
use App\Enums\OrderStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Order;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/**
 * Marks a failed order as returned to the merchant — automatically after the last allowed attempt,
 * or by a dispatcher after any failure. The merchant is charged the return fee (a % of the delivery fee)
 * and the driver who carried it earns his commission on that fee.
 */
class ReturnOrder
{
    use RecordsEvents;

    public function __construct(private DriverCustody $custody, private SyncDriverStatus $sync) {}

    public function handle(Order $order, ?User $actor, ?string $note = null): Order
    {
        if ($order->status !== OrderStatus::Failed) {
            throw new BusinessRuleException(__('wassel.errors.cannot_return'), 'status');
        }

        return DB::transaction(function () use ($order, $actor, $note) {
            $order->return_fee = Money::percent($order->delivery_fee, (int) config('wassel.return_fee_percent'));
            $order->collected_amount = 0;
            $order->driver_commission = $order->driver
                ? Money::percent($order->return_fee, (int) $order->driver->commission_percent)
                : 0;
            $this->moveTo($order, OrderStatus::Returned, $actor, ['note' => $note]);
            $this->custody->attach($order);
            if ($order->driver) {
                $this->sync->handle($order->driver);
            }

            return $order->refresh();
        });
    }
}
