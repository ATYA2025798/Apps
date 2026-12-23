<?php

namespace App\Notifications;

use App\Models\ServiceOrder;
use DateTimeInterface;

/** The owner approved a cut or a reconnection on this collector's line. */
class ServiceOrderAssigned extends PhonePush
{
    public function __construct(public ServiceOrder $order) {}

    protected function kind(): string
    {
        return 'order_assigned';
    }

    protected function text(): string
    {
        return 'order_'.$this->order->type->value;
    }

    protected function facts(): array
    {
        return ['account' => $this->order->subscriber->account_no];
    }

    public function isUrgent(): bool
    {
        return true;
    }

    public function pushExpiresAt(): DateTimeInterface
    {
        return now()->addHours(12);
    }

    public function pushTag(object $notifiable): string
    {
        return 'order-'.$this->order->id;
    }
}
