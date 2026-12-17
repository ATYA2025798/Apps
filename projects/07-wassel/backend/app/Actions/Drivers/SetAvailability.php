<?php

namespace App\Actions\Drivers;

use App\Enums\DriverStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Driver;

/** The app's "أنا متاح" switch. A driver cannot go offline while carrying orders. */
class SetAvailability
{
    public function __construct(private SyncDriverStatus $sync) {}

    public function handle(Driver $driver, bool $available): Driver
    {
        if (! $available) {
            if ($driver->activeOrders()->exists()) {
                throw new BusinessRuleException(__('wassel.errors.offline_with_orders'), 'available');
            }
            $driver->forceFill(['status' => DriverStatus::Offline, 'last_lat' => null, 'last_lng' => null, 'last_location_at' => null])->save();

            return $driver;
        }
        if (! $driver->is_active) {
            throw new BusinessRuleException(__('wassel.errors.driver_inactive'), 'available');
        }
        $driver->status = DriverStatus::Available;
        $driver->save();

        return $this->sync->handle($driver);
    }
}
