<?php

namespace App\Actions\Drivers;

use App\Enums\OrderStatus;
use App\Events\DriverMoved;
use App\Models\Driver;
use App\Models\DriverLocation;
use Carbon\CarbonImmutable;

/**
 * Spec §3: location is tracked every 30 s **only while on_the_way**. Outside that state the server stores
 * nothing and answers tracking=false so the app stops sending (acceptance criterion).
 */
class RecordDriverLocation
{
    /** @return array{tracking: bool, interval: int, stored: bool} */
    public function handle(Driver $driver, float $lat, float $lng, ?int $accuracy = null, ?string $recordedAt = null): array
    {
        $interval = (int) config('wassel.location_interval_seconds');
        $order = $driver->orders()->where('status', OrderStatus::OnTheWay)->latest('on_the_way_at')->first();
        if (! $order) {
            return ['tracking' => false, 'interval' => $interval, 'stored' => false];
        }

        $at = $recordedAt ? CarbonImmutable::parse($recordedAt)->utc() : CarbonImmutable::now();
        if ($at->gt(now()) || $at->lt(now()->subMinutes(10))) {
            $at = CarbonImmutable::now();
        }
        DriverLocation::query()->create([
            'driver_id' => $driver->id, 'order_id' => $order->id,
            'lat' => $lat, 'lng' => $lng, 'accuracy' => $accuracy, 'recorded_at' => $at,
        ]);
        if (! $driver->last_location_at || $at->gte($driver->last_location_at)) {
            $driver->forceFill(['last_lat' => $lat, 'last_lng' => $lng, 'last_location_at' => $at])->save();
            DriverMoved::dispatch($driver, $order);
        }

        return ['tracking' => true, 'interval' => $interval, 'stored' => true];
    }
}
