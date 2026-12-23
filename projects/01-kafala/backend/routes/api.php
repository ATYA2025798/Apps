<?php

use App\Http\Controllers\Api\Agent;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PushDeviceController;
use App\Http\Controllers\Api\Sponsor;
use App\Http\Controllers\Api\SyncController;
use App\Http\Controllers\Api\TusController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::middleware(['auth:sanctum'])->group(function () {
        Route::middleware('throttle:api')->group(function () {
            Route::post('auth/logout', [AuthController::class, 'logout']);
            Route::get('me', [AuthController::class, 'me']);
        });

        // ---- Field agent ----
        Route::middleware(['role:agent', 'throttle:api'])->group(function () {
            Route::get('agent/due-deliveries', [Agent\DueDeliveryController::class, 'index']);
            Route::get('agent/orphans', [Agent\OrphanController::class, 'index']);
            Route::get('agent/orphans/{orphan}', [Agent\OrphanController::class, 'show']);
            Route::post('agent/orphans/{orphan}/updates', [Agent\OrphanController::class, 'storeUpdate']);
            Route::post('agent/sessions', [Agent\SessionController::class, 'store']);
            Route::get('agent/deliveries', [Agent\DeliveryController::class, 'index']);
            Route::post('agent/deliveries', [Agent\DeliveryController::class, 'store']);
            Route::patch('agent/deliveries/{uuid}/video', [Agent\DeliveryController::class, 'attachVideo'])->whereUuid('uuid');
            Route::get('sync/changes', [SyncController::class, 'changes']);
        });

        // ---- Resumable uploads (tus 1.0.0) ----
        Route::middleware(['role:agent', 'throttle:uploads'])->group(function () {
            Route::match(['OPTIONS'], 'uploads/tus', [TusController::class, 'options']);
            Route::post('uploads/tus', [TusController::class, 'create']);
            Route::match(['HEAD'], 'uploads/tus/{uploadId}', [TusController::class, 'head'])->whereUuid('uploadId');
            Route::patch('uploads/tus/{uploadId}', [TusController::class, 'patch'])->whereUuid('uploadId');
            Route::delete('uploads/tus/{uploadId}', [TusController::class, 'delete'])->whereUuid('uploadId');
        });

        // ---- Sponsor ----
        Route::post('push-devices', [PushDeviceController::class, 'store'])->middleware(['role:sponsor', 'throttle:api']);
        Route::middleware(['role:sponsor', 'throttle:api'])->prefix('sponsor')->group(function () {
            Route::get('sponsorships', [Sponsor\SponsorshipController::class, 'index']);
            Route::get('sponsorships/{sponsorship}', [Sponsor\SponsorshipController::class, 'show']);
            Route::get('sponsorships/{sponsorship}/deliveries', [Sponsor\DeliveryController::class, 'index']);
            Route::get('deliveries/{delivery}/video', [Sponsor\DeliveryController::class, 'video']);
            Route::post('deliveries/{delivery}/viewed', [Sponsor\DeliveryController::class, 'viewed']);
            Route::get('payments', [Sponsor\PaymentController::class, 'index']);
            Route::get('receipts/{payment}.pdf', [Sponsor\PaymentController::class, 'receipt'])->name('api.sponsor.receipt');
            Route::get('orphans/{orphan}/updates', [Sponsor\OrphanController::class, 'updates']);
            Route::get('reports', [Sponsor\ReportController::class, 'index']);
            Route::get('reports/{report}.pdf', [Sponsor\ReportController::class, 'download'])->name('api.sponsor.report');
        });
    });
});
