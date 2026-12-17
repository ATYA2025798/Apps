<?php

use App\Jobs\GenerateQuarterlyReports;
use App\Support\Period;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('kafala:quarterly-reports {quarter?}', function (?string $quarter = null) {
    $quarter ??= Period::quarter(now('Asia/Gaza')->subMonths(3));
    $count = app()->call([new GenerateQuarterlyReports($quarter), 'handle']);
    $this->info("Generated {$count} reports for {$quarter}.");
})->purpose('Generate the quarterly PDF report for every sponsored orphan');

// 1 Jan / 1 Apr / 1 Jul / 1 Oct at 06:00 Gaza time → report for the quarter that just ended
Schedule::job(new GenerateQuarterlyReports)->cron('0 6 1 1,4,7,10 *')->timezone('Asia/Gaza');
