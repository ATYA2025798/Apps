<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CollectorController;
use App\Http\Controllers\Api\PushDeviceController;
use App\Http\Controllers\Api\SubscriberController;
use App\Http\Controllers\DocumentController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::middleware(['auth:sanctum', 'role:collector,subscriber', 'throttle:api'])->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::post('push-devices', [PushDeviceController::class, 'store']);

        Route::get('bills/{bill}/receipt.pdf', [DocumentController::class, 'bill'])->whereNumber('bill');
        Route::get('payments/{payment}/receipt.pdf', [DocumentController::class, 'payment'])->whereNumber('payment');
        Route::get('subscribers/{subscriber}/statement.pdf', [DocumentController::class, 'statement'])->whereNumber('subscriber');
    });

    Route::middleware(['auth:sanctum', 'role:collector', 'throttle:api'])->prefix('collector')->group(function () {
        Route::get('route', [CollectorController::class, 'route']);
        Route::post('readings/batch', [CollectorController::class, 'readings']);
        Route::post('readings/{uuid}/photo', [CollectorController::class, 'photo'])->whereUuid('uuid');
        Route::post('payments/batch', [CollectorController::class, 'payments']);
        Route::get('service-orders', [CollectorController::class, 'serviceOrders']);
        Route::post('service-orders/{order}/done', [CollectorController::class, 'completeOrder'])->whereNumber('order');
        Route::get('session', [CollectorController::class, 'session']);
        Route::post('sessions/close', [CollectorController::class, 'closeSession']);
    });

    Route::middleware(['auth:sanctum', 'role:subscriber', 'throttle:api'])->prefix('me')->group(function () {
        Route::get('account', [SubscriberController::class, 'account']);
        Route::get('bills', [SubscriberController::class, 'bills']);
        Route::get('readings', [SubscriberController::class, 'readings']);
        Route::get('schedule', [SubscriberController::class, 'schedule']);
    });
});
