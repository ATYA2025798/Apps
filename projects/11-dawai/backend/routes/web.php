<?php

use App\Http\Controllers\Web\InvoiceController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/admin'));

// Dashboard downloads (session auth; the policy limits a dispense to admin / its own pharmacy's owner).
Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/admin-exports/dispenses/{dispense}/invoice.pdf', [InvoiceController::class, 'show'])->name('exports.invoice');
});
