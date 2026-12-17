<?php

use App\Http\Controllers\DocumentController;
use App\Http\Controllers\Web\ReportExportController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/admin'));

// Staff downloads used by the Filament dashboard (session auth; DocumentController re-checks access).
Route::middleware(['web', 'auth'])->prefix('admin-docs')->group(function () {
    Route::get('bills/{bill}.pdf', [DocumentController::class, 'bill'])->name('docs.bill');
    Route::get('payments/{payment}.pdf', [DocumentController::class, 'payment'])->name('docs.payment');
    Route::get('subscribers/{subscriber}/statement.pdf', [DocumentController::class, 'statement'])->name('docs.statement');
    Route::get('reports/profit.pdf', [ReportExportController::class, 'profit'])->middleware('can:view-reports')->name('docs.profit');
});
