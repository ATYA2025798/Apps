<?php

namespace App\Notifications;

use App\Models\Setting;
use App\Models\Subscription;
use App\Support\Clock;
use DateTimeInterface;

/** The subscription ends in a few days and nothing follows it. */
class RenewalDue extends MemberPush
{
    public function __construct(public Subscription $subscription) {}

    protected function kind(): string
    {
        return 'renewal_due';
    }

    protected function words(): array
    {
        return ['gym' => Setting::get('gym_name'), 'date' => $this->subscription->end_date];
    }

    public function isUrgent(): bool
    {
        return false;
    }

    /** One day, and never after the subscription itself. */
    public function pushExpiresAt(): DateTimeInterface
    {
        return now()->addDay()->min(Clock::dayRange($this->subscription->end_date)[1]);
    }

    public function pushTag(object $notifiable): string
    {
        return 'subscription-'.$this->subscription->id;
    }
}
