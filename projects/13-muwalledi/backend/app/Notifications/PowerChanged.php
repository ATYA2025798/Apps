<?php

namespace App\Notifications;

use App\Enums\ServiceOrderType;
use App\Models\ServiceOrder;
use DateTimeInterface;

/** The subscriber's line was cut or connected again. */
class PowerChanged extends PhonePush
{
    public function __construct(public ServiceOrder $order) {}

    protected function kind(): string
    {
        return $this->order->type === ServiceOrderType::Disconnect ? 'power_off' : 'power_on';
    }

    public function isUrgent(): bool
    {
        return true;
    }

    /** Counted from the moment at the meter: when the collector's phone sends it hours later, the house already knows. */
    public function pushExpiresAt(): DateTimeInterface
    {
        return $this->order->done_at->copy()->addHours(6);
    }

    /** "Back on" replaces "off". */
    public function pushTag(object $notifiable): string
    {
        return 'power';
    }
}
