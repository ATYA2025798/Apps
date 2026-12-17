<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\Field\AssessmentController;
use App\Http\Controllers\Api\Field\FieldController;
use App\Http\Controllers\Api\Owner\OwnerController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('owner/login', [OwnerController::class, 'login'])->middleware('throttle:owner-login');

    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
        // ---- Field engineers (mobile app) ----
        Route::middleware('role:engineer')->group(function () {
            Route::post('auth/logout', [AuthController::class, 'logout']);
            Route::get('me', [AuthController::class, 'me']);
            Route::get('boq-items', [FieldController::class, 'boqItems']);
            Route::prefix('field')->group(function () {
                Route::get('areas', [FieldController::class, 'areas']);
                Route::get('buildings', [FieldController::class, 'buildings']);
                Route::post('buildings', [FieldController::class, 'storeBuilding']);
                Route::get('assessments', [AssessmentController::class, 'index']);
                Route::post('assessments/batch', [AssessmentController::class, 'batch']);
                Route::get('assessments/returned', [AssessmentController::class, 'returned']);
                Route::post('assessments/{uuid}/photos', [AssessmentController::class, 'uploadPhoto'])->whereUuid('uuid')->middleware('throttle:photos');
                Route::get('assessments/{uuid}/photos/{photoUuid}', [AssessmentController::class, 'photoStatus'])->whereUuid(['uuid', 'photoUuid']);
            });
        });

        // ---- Home owner (token issued by owner/login, tokenable = the case) ----
        Route::middleware('owner')->prefix('owner')->group(function () {
            Route::get('case', [OwnerController::class, 'show']);
            Route::post('appeals', [OwnerController::class, 'appeal']);
            Route::post('logout', [OwnerController::class, 'logout']);
        });
    });
});
