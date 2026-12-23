<?php

use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClinicController;
use App\Http\Controllers\Api\Doctor\QueueController;
use App\Http\Controllers\Api\MyQueueController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PushDeviceController;
use App\Http\Controllers\Api\RealtimeController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('auth/otp/request', [AuthController::class, 'requestOtp'])->middleware('throttle:login');
    Route::post('auth/otp/verify', [AuthController::class, 'verifyOtp'])->middleware('throttle:login');
    Route::get('realtime', RealtimeController::class);

    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);

        // ---- Booking catalogue (any signed-in user) ----
        Route::get('clinics', [ClinicController::class, 'index']);
        Route::get('clinics/{clinic}/doctors', [ClinicController::class, 'doctors']);
        Route::get('doctors/{doctor}/slots', [ClinicController::class, 'slots']);

        // ---- Patient ----
        Route::middleware('role:patient')->group(function () {
            Route::get('appointments', [AppointmentController::class, 'index']);
            Route::post('appointments', [AppointmentController::class, 'store']);
            Route::get('appointments/{appointment}', [AppointmentController::class, 'show']);
            Route::delete('appointments/{appointment}', [AppointmentController::class, 'destroy']);
            Route::get('me/queue', MyQueueController::class);
        });

        // ---- Doctor ----
        Route::middleware('role:doctor')->prefix('doctor/queue')->group(function () {
            Route::get('/', [QueueController::class, 'show']);
            Route::post('next', [QueueController::class, 'next']);
            Route::post('tickets/{ticket}/start', [QueueController::class, 'start']);
            Route::post('tickets/{ticket}/skip', [QueueController::class, 'skip']);
            Route::post('tickets/{ticket}/recall', [QueueController::class, 'recall']);
            Route::post('tickets/{ticket}/restore', [QueueController::class, 'restore']);
            Route::post('tickets/{ticket}/finish', [QueueController::class, 'finish']);
        });

        Route::post('push-devices', [PushDeviceController::class, 'store']);
        Route::get('notifications', [NotificationController::class, 'index']);
        Route::post('notifications/{id}/read', [NotificationController::class, 'read']);
        Route::post('notifications/read-all', [NotificationController::class, 'readAll']);
    });
});
