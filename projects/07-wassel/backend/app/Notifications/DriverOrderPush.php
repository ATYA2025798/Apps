<?php

namespace App\Notifications;

use App\Models\Order;
use App\Push\FcmChannel;
use App\Push\FcmClient;
use App\Push\RingsPhone;
use DateTimeInterface;
use Illuminate\Notifications\Notification;

/**
 * Rings a driver's phone about one order; nothing is stored, the app's order list is the record.
 * The text shows on a locked screen, so it never carries the customer's name, phone or address.
 */
abstract class DriverOrderPush extends Notification implements RingsPhone
{
    public function __construct(public Order $order) {}

    abstract protected function kind(): string;

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return FcmClient::enabled() ? [FcmChannel::class] : [];
    }

    public function isUrgent(): bool
    {
        return true;
    }

    public function pushExpiresAt(): DateTimeInterface
    {
        return now()->addHour();
    }

    /** One line per order: "taken away" replaces "assigned". */
    public function pushTag(object $notifiable): string
    {
        return 'order-'.$this->order->id;
    }

    /** @return array{kind: string, order_id: int, title: string, body: string} */
    public function toArray(object $notifiable): array
    {
        $text = fn (string $part) => __('wassel.push.'.$this->kind().'.'.$part, [
            'number' => $this->order->number, 'merchant' => $this->order->merchant->name, 'zone' => $this->order->zone->name,
        ], $notifiable->locale ?: null);

        return ['kind' => $this->kind(), 'order_id' => $this->order->id, 'title' => $text('title'), 'body' => $text('body')];
    }
}
