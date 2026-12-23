<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\Member;
use App\Http\Controllers\Api\PushDeviceController;
use App\Http\Controllers\Api\Reception;
use App\Http\Controllers\Api\Trainer;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);

        // ---- Member app ----
        Route::middleware('role:member')->group(function () {
            Route::get('me/membership', [Member\MembershipController::class, 'show']);
            Route::get('me/progress', [Member\ProgressController::class, 'show']);
            Route::get('me/bookings', [Member\BookingController::class, 'index']);
            Route::get('classes', [Member\ClassController::class, 'index']);
            Route::post('bookings', [Member\BookingController::class, 'store']);
            Route::delete('bookings/{booking}', [Member\BookingController::class, 'destroy']);
            Route::post('push-devices', [PushDeviceController::class, 'store']);
        });

        // ---- Reception (offline-first scanner) ----
        Route::middleware('role:reception,admin')->prefix('reception')->group(function () {
            Route::get('sections', [Reception\SectionController::class, 'index']);
            Route::get('members', [Reception\MemberController::class, 'index']);
            Route::post('check-ins/batch', [Reception\CheckInController::class, 'batch']);
            Route::get('today', [Reception\CheckInController::class, 'today']);
        });

        // ---- Trainer ----
        Route::middleware('role:trainer')->prefix('trainer')->group(function () {
            Route::get('members', [Trainer\MemberController::class, 'index']);
            Route::get('members/{member}', [Trainer\MemberController::class, 'show']);
            Route::post('members/{member}/measurements', [Trainer\MemberController::class, 'storeMeasurement']);
            Route::put('members/{member}/workout-plan', [Trainer\MemberController::class, 'updatePlan']);
            Route::get('sessions', [Trainer\SessionController::class, 'index']);
            Route::post('sessions/{session}/attendance', [Trainer\SessionController::class, 'attendance']);
        });
    });
});
