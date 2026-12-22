<?php

use App\Http\Controllers\Web\DeliveryMessageController;
use App\Http\Controllers\Web\MediaController;
use App\Http\Controllers\Web\ShareController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/admin'));

// Public sponsor page (token link sent via WhatsApp). Throttled to slow down token guessing.
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/v/{token}', [ShareController::class, 'show'])->name('share.show');
    Route::get('/v/{token}/video', [ShareController::class, 'video'])->name('share.video');
});

Route::get('/media/orphans/{orphan}/photo', [MediaController::class, 'orphanPhoto'])
    ->middleware('signed')->name('media.orphan-photo');

Route::middleware('auth')->get('/admin/deliveries/{delivery}/whatsapp', DeliveryMessageController::class)->name('admin.deliveries.whatsapp');

Route::middleware('auth')->prefix('admin/media')->name('admin.media.')->group(function () {
    Route::get('videos/{video}', [MediaController::class, 'video'])->name('video');
    Route::get('videos/{video}/thumbnail', [MediaController::class, 'thumbnail'])->name('thumbnail');
    Route::get('deliveries/{delivery}/signature', [MediaController::class, 'signature'])->name('signature');
    Route::get('documents/{document}', [MediaController::class, 'document'])->name('document');
    Route::get('payments/{payment}/receipt', [MediaController::class, 'receipt'])->name('receipt');
    Route::get('reports/{report}', [MediaController::class, 'report'])->name('report');
});
