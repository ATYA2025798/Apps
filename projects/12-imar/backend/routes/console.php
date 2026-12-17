<?php

use App\Models\AssessmentPhoto;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

// Partial photo uploads abandoned for a week are removed (the app restarts them from offset 0 if it still has the file).
Artisan::command('imar:prune-partial-photos', function () {
    $n = 0;
    AssessmentPhoto::query()->whereNull('completed_at')->where('updated_at', '<', now()->subDays(7))->each(function (AssessmentPhoto $p) use (&$n) {
        Storage::disk(config('imar.photos.disk'))->delete($p->partialPath());
        $p->delete();
        $n++;
    });
    $this->info("Deleted {$n} abandoned partial photos.");
})->purpose('Delete partial photo uploads idle for 7 days');

Schedule::command('imar:prune-partial-photos')->dailyAt('03:10');
