<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\Driver\DriverController;
use App\Http\Controllers\Api\Driver\DriverOrderController;
use App\Http\Controllers\Api\Merchant\MerchantOrderController;
use App\Http\Controllers\Api\PushDeviceController;
use App\Http\Controllers\Api\RealtimeController;
use App\Http\Controllers\Api\TrackingController;
use App\Http\Controllers\Api\ZoneController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::get('realtime', RealtimeController::class);
    Route::get('track/{token}', [TrackingController::class, 'show'])->where('token', '[A-Za-z0-9]{32}')->middleware('throttle:60,1');

    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::get('zones', [ZoneController::class, 'index']);

        // ---- Driver app ----
        Route::middleware('role:driver')->group(function () {
            Route::get('driver/orders', [DriverOrderController::class, 'index']);
            Route::get('driver/orders/{order}', [DriverOrderController::class, 'show']);
            Route::post('orders/{order}/status', [DriverOrderController::class, 'status']);
            Route::post('driver/availability', [DriverController::class, 'availability']);
            Route::post('driver/location', [DriverController::class, 'location'])->middleware('throttle:location');
            Route::get('driver/settlement/today', [DriverController::class, 'today']);
            Route::get('driver/settlements', [DriverController::class, 'settlements']);
            Route::post('push-devices', [PushDeviceController::class, 'store']);
        });

        // ---- Merchant (portal users / integrations) ----
        Route::middleware('role:merchant')->prefix('merchant')->group(function () {
            Route::get('orders', [MerchantOrderController::class, 'index']);
            Route::post('orders', [MerchantOrderController::class, 'store']);
            Route::get('orders/{order}', [MerchantOrderController::class, 'show']);
            Route::get('customers/lookup', [MerchantOrderController::class, 'lookup']);
            Route::get('settlements', [MerchantOrderController::class, 'settlements']);
        });
    });
});
