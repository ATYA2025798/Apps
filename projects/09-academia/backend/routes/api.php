<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\PushDeviceController;
use App\Http\Controllers\Api\Student\StudentController;
use App\Http\Controllers\Api\Trainer\TrainerController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');

    // ---- Public catalog ----
    Route::middleware('throttle:api')->group(function () {
        Route::get('courses', [CourseController::class, 'index']);
        Route::get('courses/{course}', [CourseController::class, 'show']);
    });

    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::post('me/password', [AuthController::class, 'changePassword']);

        // ---- Student ----
        Route::middleware('role:student')->group(function () {
            Route::get('me/enrollments', [StudentController::class, 'enrollments']);
            Route::get('me/schedule', [StudentController::class, 'schedule']);
            Route::get('me/installments', [StudentController::class, 'installments']);
            Route::get('me/certificates', [StudentController::class, 'certificates']);
            Route::get('me/certificates/{certificate}/pdf', [StudentController::class, 'certificatePdf']);
            Route::post('attendance/scan', [StudentController::class, 'scan'])->middleware('throttle:scan');
            Route::post('push-devices', [PushDeviceController::class, 'store']);
        });

        // ---- Trainer ----
        Route::middleware('role:trainer')->group(function () {
            Route::get('trainer/groups', [TrainerController::class, 'groups']);
            Route::get('trainer/groups/{group}/sessions', [TrainerController::class, 'sessions']);
            Route::get('trainer/groups/{group}/students', [TrainerController::class, 'students']);
            Route::post('sessions/{session}/open', [TrainerController::class, 'open']);
            Route::post('sessions/{session}/close', [TrainerController::class, 'close']);
            Route::get('sessions/{session}/qr', [TrainerController::class, 'qr']);
            Route::get('sessions/{session}/attendance', [TrainerController::class, 'attendance']);
            Route::post('sessions/{session}/attendance/manual', [TrainerController::class, 'manual']);
        });
    });
});
