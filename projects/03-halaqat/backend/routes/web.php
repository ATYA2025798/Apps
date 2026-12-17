<?php

use App\Http\Controllers\Web\CircleReportPdfController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/admin'));

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/admin/reports/circles/{circle}.pdf', CircleReportPdfController::class)->name('report.circle.pdf');
});
