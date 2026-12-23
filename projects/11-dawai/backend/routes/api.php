<?php

use App\Http\Controllers\Api\AlertController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ExchangeController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PharmacyController;
use App\Http\Controllers\Api\PublicSearchController;
use App\Http\Controllers\Api\PushDeviceController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('auth/register', [AuthController::class, 'register'])->middleware('throttle:login');

    // Public / patient search: no login needed. Indicator only — no quantities, no prices, no hidden pharmacies.
    Route::middleware('throttle:public')->group(function () {
        Route::get('medicines/search', [PublicSearchController::class, 'search']);
        Route::get('medicines/{medicine}/availability', [PublicSearchController::class, 'availability'])->whereNumber('medicine');
        Route::get('medicines/{medicine}/alternatives', [PublicSearchController::class, 'alternatives'])->whereNumber('medicine');
    });

    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::get('me/notifications', [NotificationController::class, 'index']);
        Route::post('me/notifications/read', [NotificationController::class, 'markRead']);
        Route::post('push-devices', [PushDeviceController::class, 'store']);

        Route::middleware('role:patient')->group(function () {
            Route::get('availability-alerts', [AlertController::class, 'index']);
            Route::post('availability-alerts', [AlertController::class, 'store']);
            Route::delete('availability-alerts/{alert}', [AlertController::class, 'destroy'])->whereNumber('alert');
        });

        Route::middleware(['role:pharmacy_owner,pharmacist', 'staff'])->group(function () {
            Route::get('pharmacy/catalog', [PharmacyController::class, 'catalog']);
            Route::get('pharmacy/batches', [PharmacyController::class, 'batches']);
            Route::post('pharmacy/dispenses/batch', [PharmacyController::class, 'syncDispenses']);
            Route::get('pharmacy/dispenses', [PharmacyController::class, 'dispenses']);
            Route::get('pharmacy/dispenses/{dispense}', [PharmacyController::class, 'dispense'])->whereNumber('dispense');
            Route::post('pharmacy/receipts', [PharmacyController::class, 'receive']);
            Route::get('pharmacy/expiry-alerts', [PharmacyController::class, 'expiryAlerts']);
            Route::get('pharmacy/conflicts', [PharmacyController::class, 'conflicts']);

            Route::get('exchange/offers', [ExchangeController::class, 'offers']);
            Route::post('exchange/offers', [ExchangeController::class, 'store']);
            Route::post('exchange/offers/{offer}/close', [ExchangeController::class, 'close'])->whereNumber('offer');
            Route::post('exchange/offers/{offer}/requests', [ExchangeController::class, 'request'])->whereNumber('offer');
            Route::get('transfers', [ExchangeController::class, 'transfers']);
            Route::post('transfers/{transfer}/{action}', [ExchangeController::class, 'act'])
                ->whereNumber('transfer')->whereIn('action', ['accept', 'reject', 'ship', 'receive', 'cancel']);
        });
    });
});
