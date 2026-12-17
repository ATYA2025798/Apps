<?php

namespace App\Actions\Drivers;

use App\Enums\DriverStatus;
use App\Models\Driver;

/** An online driver is "busy" while he has active orders, otherwise "available". Offline stays offline. */
class SyncDriverStatus
{
    public function handle(Driver $driver): Driver
    {
        if ($driver->status === DriverStatus::Offline) {
            return $driver;
        }
        $status = $driver->activeOrders()->exists() ? DriverStatus::Busy : DriverStatus::Available;
        if ($driver->status !== $status) {
            $driver->status = $status;
            $driver->save();
        }

        return $driver;
    }
}
