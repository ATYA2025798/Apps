<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Every order status change. Private channel `dispatch` (staff dashboards) + public channel
 * `track.{token}` for the customer's page. Payloads carry no names, phones or addresses.
 * Clients poll as a fallback when Reverb is unreachable.
 */
class OrderChanged implements ShouldBroadcastNow, ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public Order $order) {}

    /** @return list<Channel> */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('dispatch'), new Channel('track.'.$this->order->tracking_token)];
    }

    public function broadcastAs(): string
    {
        return 'order.changed';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->order->id,
            'number' => $this->order->number,
            'status' => $this->order->status->value,
            'driver_id' => $this->order->driver_id,
            'at' => now()->toIso8601String(),
        ];
    }
}
