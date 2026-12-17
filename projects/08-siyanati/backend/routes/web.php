<?php

use App\Http\Controllers\Web\FileController;
use App\Http\Controllers\Web\ReceiptController;
use App\Http\Controllers\Web\TrackingPageController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/admin'));

// Public tracking page (no login; the 32-character token in the receipt QR is the secret).
Route::get('/s/{token}', [TrackingPageController::class, 'show'])->where('token', '[A-Za-z0-9]{32}')->middleware('throttle:public')->name('track');
Route::post('/s/{token}/decision', [TrackingPageController::class, 'decide'])->where('token', '[A-Za-z0-9]{32}')->middleware('throttle:public')->name('track.decide');

// Signed photo URLs (app + dashboard) and staff-only files.
Route::get('/files/photos/{photo}', [FileController::class, 'photo'])->middleware('signed')->name('photos.show');
Route::middleware('auth')->group(function () {
    Route::get('/admin/tickets/{ticket}/receipt', [ReceiptController::class, 'show'])->name('receipt');
    Route::get('/files/signatures/{ticket}', [FileController::class, 'signature'])->name('signature.show');
});
