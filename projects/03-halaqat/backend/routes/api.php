<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\Guardian;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PushDeviceController;
use App\Http\Controllers\Api\QuranController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\Teacher;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);

        // Reference data (surahs + 604 pages) — cached by the app for offline pickers and the map.
        Route::get('quran/meta', [QuranController::class, 'meta']);

        // ---- Teacher (own circle only) ----
        Route::middleware('role:teacher')->prefix('teacher')->group(function () {
            Route::get('circle', [Teacher\CircleController::class, 'show']);
            Route::post('attendance/batch', [Teacher\AttendanceController::class, 'batch']);
            Route::get('recitations', [Teacher\RecitationController::class, 'index']);
            Route::post('recitations', [Teacher\RecitationController::class, 'store']);
            Route::post('recitations/batch', [Teacher\RecitationController::class, 'batch']);
        });

        // ---- Any role that may view the student (teacher, parent, staff) — policy-checked ----
        Route::prefix('students/{student}')->group(function () {
            Route::get('/', [StudentController::class, 'show']);
            Route::get('mushaf-map', [StudentController::class, 'mushafMap']);
            Route::get('review-today', [StudentController::class, 'reviewToday']);
            Route::get('recitations', [StudentController::class, 'recitations']);
            Route::get('attendance', [StudentController::class, 'attendance']);
        });

        // ---- Parent (own children only) ----
        Route::middleware('role:parent')->prefix('parent')->group(function () {
            Route::get('children', [Guardian\ChildrenController::class, 'index']);
            Route::get('children/{student}/summary', [Guardian\ChildrenController::class, 'summary']);
        });

        Route::post('push-devices', [PushDeviceController::class, 'store']);
        Route::get('notifications', [NotificationController::class, 'index']);
        Route::post('notifications/{id}/read', [NotificationController::class, 'read']);
        Route::post('notifications/read-all', [NotificationController::class, 'readAll']);
    });
});
