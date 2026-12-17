<?php

use App\Http\Controllers\Web\CatalogController;
use App\Http\Controllers\Web\CertificateController;
use App\Http\Controllers\Web\LiveController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('catalog.index'));

// ---- Public (no login) ----
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/courses', [CatalogController::class, 'index'])->name('catalog.index');
    Route::get('/courses/{course:slug}', [CatalogController::class, 'show'])->name('catalog.show');
    Route::get('/verify/{token}', [CertificateController::class, 'verify'])->name('certificates.verify');
});
Route::post('/courses/{course:slug}/register', [CatalogController::class, 'register'])
    ->middleware('throttle:public-forms')->name('catalog.register');

// ---- Staff (dashboard session) ----
Route::middleware('auth')->group(function () {
    Route::get('/live/{session}', [LiveController::class, 'show'])->name('live.show');
    Route::get('/live/{session}/frame', [LiveController::class, 'frame'])->name('live.frame');
    Route::get('/certificates/{certificate}/pdf', [CertificateController::class, 'pdf'])->name('certificates.pdf');
});
