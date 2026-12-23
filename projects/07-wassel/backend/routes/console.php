<?php

use App\Models\DriverLocation;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Privacy: location points are kept for a short time only.
Artisan::command('wassel:prune-locations', function () {
    $n = DriverLocation::query()->where('recorded_at', '<', now()->subDays((int) config('wassel.location_retention_days')))->delete();
    $this->info("Deleted {$n} location points.");
})->purpose('Delete driver location points older than the retention period');

Schedule::command('wassel:prune-locations')->dailyAt('03:10');

// Sends queued phone notifications even where no permanent worker runs (at most a minute late).
Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping(5);
