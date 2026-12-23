<?php

namespace App\Notifications;

use App\Models\Bill;
use App\Models\BillingPeriod;
use DateTimeInterface;

/** A new bill is waiting in the subscriber's app. */
class BillIssued extends PhonePush
{
    public function __construct(public Bill $bill, public BillingPeriod $period) {}

    protected function kind(): string
    {
        return 'bill_issued';
    }

    protected function facts(): array
    {
        return ['number' => $this->bill->number];
    }

    /** Old periods entered to bring the history in stay silent. */
    public function pushExpiresAt(): DateTimeInterface
    {
        return min(now()->addDays(3), $this->period->endsAtUtc()->addDays(30));
    }

    /** Several bills in a row leave one line on the phone. */
    public function pushTag(object $notifiable): string
    {
        return 'bill';
    }
}
