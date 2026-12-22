<?php

use App\Models\Subscription;
use App\Support\Reminder;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/admin'));

// WhatsApp renewal reminder: note when it was opened, so the second receptionist does not send it again.
Route::get('/remind/{subscription}', function (Subscription $subscription) {
    abort_unless((bool) auth()->user()?->can('update', $subscription), 403);
    $url = Reminder::url($subscription);
    $subscription->forceFill(['reminded_at' => now()])->saveQuietly();

    return $url ? redirect()->away($url) : back();
})->name('remind');
