<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PartController;
use App\Http\Controllers\Api\TicketController;
use App\Http\Controllers\Api\TrackingController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');

    // ---- Public (customer, no login): the token is the secret ----
    Route::middleware('throttle:public')->group(function () {
        Route::get('s/{token}', [TrackingController::class, 'show'])->where('token', '[A-Za-z0-9]{32}');
        Route::post('s/{token}/decision', [TrackingController::class, 'decide'])->where('token', '[A-Za-z0-9]{32}');
    });

    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);

        // ---- Technician app ----
        Route::middleware('role:technician')->group(function () {
            Route::get('tech/tickets', [TicketController::class, 'mine']);
            Route::get('tickets/by-token/{token}', [TicketController::class, 'byToken'])->where('token', '[A-Za-z0-9]{32}');
            Route::get('tickets/{ticket}', [TicketController::class, 'show']);
            Route::post('tickets/{ticket}/status', [TicketController::class, 'status']);
            Route::post('tickets/{ticket}/quote', [TicketController::class, 'quote']);
            Route::post('tickets/{ticket}/photos', [TicketController::class, 'photo']);
            Route::post('tickets/{ticket}/parts', [TicketController::class, 'addPart']);
            Route::delete('tickets/{ticket}/parts/{line}', [TicketController::class, 'removePart']);
            Route::post('tickets/{ticket}/reveal-lock', [TicketController::class, 'revealLock'])->middleware('throttle:reveal');
            Route::get('parts', [PartController::class, 'index']);
        });
    });
});
