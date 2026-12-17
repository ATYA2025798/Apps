<?php

namespace App\Actions\Orders;

use App\Enums\FailureReason;
use App\Enums\OrderStatus;
use App\Events\OrderChanged;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\User;
use Carbon\CarbonInterface;

/** Shared by the order actions: move the status, stamp its timestamp, append the history event. */
trait RecordsEvents
{
    /** @param array{client_uuid?: ?string, lat?: ?float, lng?: ?float, reason?: ?FailureReason, note?: ?string, photo_path?: ?string, happened_at?: ?CarbonInterface} $meta */
    protected function moveTo(Order $order, OrderStatus $to, ?User $actor, array $meta = []): OrderEvent
    {
        $from = $order->status;
        $at = $meta['happened_at'] ?? now();
        $order->status = $to;
        if ($col = $to->timestampColumn()) {
            $order->{$col} = $at;
        }
        $order->save();

        $event = $order->events()->create([
            'client_uuid' => $meta['client_uuid'] ?? null,
            'status' => $to,
            'from_status' => $from === $to ? null : $from,
            'actor_id' => $actor?->id,
            'driver_id' => $order->driver_id,
            'lat' => $meta['lat'] ?? null,
            'lng' => $meta['lng'] ?? null,
            'reason' => $meta['reason'] ?? null,
            'note' => $meta['note'] ?? null,
            'photo_path' => $meta['photo_path'] ?? null,
            'happened_at' => $at,
        ]);

        OrderChanged::dispatch($order);

        return $event;
    }
}
