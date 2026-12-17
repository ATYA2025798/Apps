<?php

use App\Http\Controllers\Web\MediaController;
use App\Http\Controllers\Web\TrackingPageController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/admin'));

// Public tracking page for the customer (no login; the 32-char token is the secret).
Route::get('/t/{token}', [TrackingPageController::class, 'show'])->where('token', '[A-Za-z0-9]{32}')->middleware('throttle:60,1')->name('track');

// Proof-of-delivery / failure photos for signed-in dashboard users (private disk).
Route::get('/media/events/{event}', [MediaController::class, 'event'])->middleware('auth')->name('media.event');
