<?php

use App\Http\Controllers\Web\LabelsController;
use App\Http\Controllers\Web\ReportExportController;
use App\Http\Controllers\Web\StatementController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/admin'));

// Public customer statement (secret token link). Throttled to slow down token guessing.
Route::get('/s/{token}', [StatementController::class, 'show'])->middleware('throttle:public')->name('statement.show');

// Owner-only downloads used by the Filament dashboard.
Route::middleware(['web', 'auth', 'can:view-reports'])->group(function () {
    Route::get('/admin-exports/report.pdf', [ReportExportController::class, 'pdf'])->name('exports.report.pdf');
    Route::get('/admin-exports/report.xlsx', [ReportExportController::class, 'xlsx'])->name('exports.report.xlsx');
    Route::get('/admin-exports/labels', [LabelsController::class, 'show'])->name('exports.labels');
});
