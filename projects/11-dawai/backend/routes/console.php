<?php

use App\Actions\Stock\ExpireBatches;
use App\Actions\Stock\SendExpiryWarnings;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('dawai:expire-batches', function (ExpireBatches $expire, SendExpiryWarnings $warn) {
    $n = $expire->handle();
    $w = $warn->handle();
    $this->info("Expired batches: {$n} · expiry warnings sent: {$w}");
})->purpose('Zero out expired batches (expire movement) and send the 90/30-day expiry warnings');

// Daily at 00:15 Gaza time.
Schedule::command('dawai:expire-batches')->dailyAt('00:15')->timezone('Asia/Gaza')->withoutOverlapping();

// Sends queued phone notifications even where no permanent worker runs (at most a minute late).
Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping(5);
