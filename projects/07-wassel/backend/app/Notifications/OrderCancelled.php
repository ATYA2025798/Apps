<?php

namespace App\Notifications;

/** The order was cancelled before this driver picked it up. */
class OrderCancelled extends DriverOrderPush
{
    protected function kind(): string
    {
        return 'order_cancelled';
    }
}
