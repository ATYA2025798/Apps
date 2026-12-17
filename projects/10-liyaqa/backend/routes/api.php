<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\Distributor;
use App\Http\Controllers\Api\Donor;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::middleware(['auth:sanctum'])->group(function () {
        Route::middleware('throttle:api')->group(function () {
            Route::post('auth/logout', [AuthController::class, 'logout']);
            Route::get('me', [AuthController::class, 'me']);
        });

        // ---- Distributor (field app, offline-first) ----
        Route::middleware(['role:distributor', 'throttle:api'])->prefix('distributor')->group(function () {
            Route::get('points', [Distributor\PointController::class, 'index']);
            Route::get('today', [Distributor\TodayController::class, 'show']);
            Route::get('households', [Distributor\HouseholdController::class, 'index']);
            Route::get('claims', [Distributor\ClaimController::class, 'index']);
            Route::post('claims/batch', [Distributor\ClaimController::class, 'batch']);
        });

        // ---- Donor ----
        Route::middleware(['role:donor', 'throttle:api'])->prefix('donor')->group(function () {
            Route::get('reports', [Donor\ReportController::class, 'index']);
            Route::get('reports/{report}', [Donor\ReportController::class, 'show']);
        });
    });
});
