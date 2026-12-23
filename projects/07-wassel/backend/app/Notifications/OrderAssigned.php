<?php

namespace App\Notifications;

/** The order is now this driver's to pick up. */
class OrderAssigned extends DriverOrderPush
{
    protected function kind(): string
    {
        return 'order_assigned';
    }
}
