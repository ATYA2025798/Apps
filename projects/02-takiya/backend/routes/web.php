<?php

use App\Http\Controllers\Web\PublicReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/admin'));

// Public donor report (token link). Throttled to slow down token guessing.
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/r/{token}', [PublicReportController::class, 'show'])->name('report.public');
    Route::get('/r/{token}/photos/{batch}/{index}', [PublicReportController::class, 'photo'])
        ->whereNumber('index')->name('report.photo');
});
