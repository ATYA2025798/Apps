<?php

namespace App\Notifications;

use DateTimeInterface;

/** The owner cancelled a payment recorded by mistake. */
class PaymentCancelled extends PaymentRecorded
{
    protected function kind(): string
    {
        return 'payment_cancelled';
    }

    public function pushExpiresAt(): DateTimeInterface
    {
        return now()->addDays(3);
    }
}
