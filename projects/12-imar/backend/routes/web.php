<?php

use App\Http\Controllers\Web\ExportController;
use App\Http\Controllers\Web\MediaController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/admin'));

// Private files and exports for signed-in dashboard users (row-level checks in the controllers).
Route::middleware('auth')->group(function () {
    Route::get('/media/photos/{photo}', [MediaController::class, 'photo'])->name('media.photo');
    Route::get('/media/appeals/{appeal}/{index}', [MediaController::class, 'appeal'])->whereNumber('index')->name('media.appeal');
    Route::get('/exports/cases.csv', [ExportController::class, 'csv'])->name('reports.export');
    Route::get('/cases/{case}/pdf', [ExportController::class, 'casePdf'])->name('cases.pdf');
});
