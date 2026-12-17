<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CashSessionController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SaleController;
use App\Http\Controllers\Api\StockController;
use App\Http\Controllers\Api\SyncController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::middleware(['auth:sanctum', 'role:owner,cashier', 'throttle:api'])->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::post('auth/verify-pin', [AuthController::class, 'verifyPin'])->middleware('throttle:pin');

        Route::get('sync/catalog', [SyncController::class, 'catalog']);

        Route::post('sales/batch', [SaleController::class, 'batch']);
        Route::get('sales', [SaleController::class, 'index']);
        Route::get('sales/{sale}', [SaleController::class, 'show'])->whereNumber('sale');

        Route::get('customers', [CustomerController::class, 'index']);
        Route::post('customers', [CustomerController::class, 'store']);
        Route::get('customers/{customer}', [CustomerController::class, 'show'])->whereNumber('customer');
        Route::get('customers/{customer}/statement', [CustomerController::class, 'statement'])->whereNumber('customer');
        Route::post('customers/{customer}/payments', [CustomerController::class, 'payment'])->whereNumber('customer');

        Route::post('products/{product}/stock-adjustments', [StockController::class, 'adjust'])->whereNumber('product');

        Route::get('reports/daily', [ReportController::class, 'daily']);

        Route::get('cash-sessions/current', [CashSessionController::class, 'current']);
        Route::post('cash-sessions/open', [CashSessionController::class, 'open']);
        Route::post('cash-sessions/close', [CashSessionController::class, 'close']);
    });
});
