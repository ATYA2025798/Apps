<?php

namespace App\Events;

use App\Models\Driver;
use App\Models\Order;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/** A new location ping while on_the_way: live map (private) + the order's tracking page (public, position only). */
class DriverMoved implements ShouldBroadcastNow
{
    use Dispatchable;

    public function __construct(public Driver $driver, public Order $order) {}

    /** @return list<Channel> */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('dispatch'), new Channel('track.'.$this->order->tracking_token)];
    }

    public function broadcastAs(): string
    {
        return 'driver.moved';
    }

    public function broadcastWith(): array
    {
        return [
            'driver_id' => $this->driver->id,
            'lat' => $this->driver->last_lat,
            'lng' => $this->driver->last_lng,
            'at' => $this->driver->last_location_at?->toIso8601String(),
        ];
    }
}
