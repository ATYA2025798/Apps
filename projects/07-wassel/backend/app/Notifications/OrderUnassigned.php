<?php

namespace App\Notifications;

/** The dispatcher took the order back or gave it to another driver. */
class OrderUnassigned extends DriverOrderPush
{
    protected function kind(): string
    {
        return 'order_unassigned';
    }
}
