<?php

use App\Enums\Role;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DonorController;
use App\Http\Controllers\Api\HospitalRequestController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PushDeviceController;
use Illuminate\Support\Facades\Route;

$staff = 'role:'.Role::Admin->value.','.Role::HospitalStaff->value;

Route::prefix('v1')->group(function () use ($staff) {
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('auth/otp/request', [AuthController::class, 'requestOtp'])->middleware('throttle:login');
    Route::post('auth/otp/verify', [AuthController::class, 'verifyOtp'])->middleware('throttle:login');
    Route::get('options', [DonorController::class, 'options']);

    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () use ($staff) {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);

        // ---- Donor app ----
        Route::middleware('role:'.Role::Donor->value)->group(function () {
            Route::get('donor/profile', [DonorController::class, 'show']);
            Route::put('donor/profile', [DonorController::class, 'update']);
            Route::put('donor/availability', [DonorController::class, 'availability']);
            Route::get('donor/eligibility', [DonorController::class, 'eligibility']);
            Route::get('donor/requests/nearby', [DonorController::class, 'nearby']);
            Route::get('donor/requests/{bloodRequest}', [DonorController::class, 'showRequest']);
            Route::post('requests/{bloodRequest}/respond', [DonorController::class, 'respond']);
            Route::get('donor/donations', [DonorController::class, 'donations']);
        });

        // ---- Hospital staff ----
        Route::middleware($staff)->group(function () {
            Route::get('requests', [HospitalRequestController::class, 'index']);
            Route::post('requests', [HospitalRequestController::class, 'store']);
            Route::get('requests/{bloodRequest}', [HospitalRequestController::class, 'show']);
            Route::get('requests/{bloodRequest}/responses', [HospitalRequestController::class, 'responses']);
            Route::post('requests/{bloodRequest}/cancel', [HospitalRequestController::class, 'cancel']);
            Route::post('responses/{response}/arrived', [HospitalRequestController::class, 'arrived']);
            Route::post('responses/{response}/no-show', [HospitalRequestController::class, 'noShow']);
            Route::post('responses/{response}/confirm-donation', [HospitalRequestController::class, 'confirmDonation']);
        });

        Route::post('push-devices', [PushDeviceController::class, 'store']);
        Route::get('notifications', [NotificationController::class, 'index']);
        Route::post('notifications/{id}/read', [NotificationController::class, 'read']);
        Route::post('notifications/read-all', [NotificationController::class, 'readAll']);
    });
});
