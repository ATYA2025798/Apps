<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && ($user->isStaff() || $user->isMerchant() || $user->isDriver());
    }

    public function view(User $user, Order $order): bool
    {
        return $user->is_active && Order::query()->whereKey($order->id)->visibleTo($user)->exists();
    }

    public function create(User $user): bool
    {
        return $user->is_active && ($user->isStaff() || ($user->isMerchant() && $user->merchant_id !== null));
    }

    /** Edit details: staff until delivered; a merchant only while the order is still new. */
    public function update(User $user, Order $order): bool
    {
        if (! $user->is_active) {
            return false;
        }
        if ($user->isStaff()) {
            return ! $order->status->isFinal();
        }

        return $user->isMerchant() && $order->merchant_id === $user->merchant_id && $order->status === OrderStatus::New;
    }

    /** Cancel (soft delete): only orders nobody has picked up yet. */
    public function delete(User $user, Order $order): bool
    {
        return in_array($order->status, [OrderStatus::New, OrderStatus::Assigned], true) && $this->update($user, $order)
            && ($user->isStaff() || $order->status === OrderStatus::New);
    }

    public function assign(User $user, Order $order): bool
    {
        return $user->is_active && $user->isStaff()
            && in_array($order->status, [OrderStatus::New, OrderStatus::Assigned, OrderStatus::Failed], true);
    }

    public function return(User $user, Order $order): bool
    {
        return $user->is_active && $user->isStaff() && $order->status === OrderStatus::Failed;
    }

    /** The driver app moves only the driver's own orders. */
    public function transition(User $user, Order $order): bool
    {
        return $user->is_active && $user->isDriver() && $order->driver_id !== null && $order->driver_id === $user->driver?->id;
    }
}
