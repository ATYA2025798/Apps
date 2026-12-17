<?php

use App\Http\Controllers\Web\BookingController;
use App\Http\Controllers\Web\DisplayController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/admin'));

// Public pages (no login). Bound by clinic slug.
Route::get('/display/{clinic:slug}', [DisplayController::class, 'show'])->name('display');
Route::get('/display/{clinic:slug}/state', [DisplayController::class, 'state'])->middleware('throttle:60,1')->name('display.state');

Route::get('/book/{clinic:slug}', [BookingController::class, 'form'])->name('book');
Route::get('/book/{clinic:slug}/slots', [BookingController::class, 'slots'])->middleware('throttle:60,1')->name('book.slots');
Route::post('/book/{clinic:slug}', [BookingController::class, 'store'])->middleware('throttle:10,1')->name('book.store');
Route::get('/b/{code}', [BookingController::class, 'track'])->where('code', '[A-Za-z0-9]{8}')->name('track');
Route::post('/b/{code}/cancel', [BookingController::class, 'cancel'])->where('code', '[A-Za-z0-9]{8}')->middleware('throttle:10,1')->name('track.cancel');
