<?php

namespace App\Providers;

use App\Services\Messaging\MessagingChannel;
use App\Services\Messaging\WaMeChannel;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Default messaging driver: wa.me deep links. Swap for a WhatsApp Cloud API driver later.
        $this->app->bind(MessagingChannel::class, WaMeChannel::class);
    }

    public function boot(): void
    {
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(10)->by($request->ip()),
            Limit::perMinute(5)->by((string) $request->input('phone')),
        ]);
        // tus PATCH chunks (2MB each) need a higher ceiling than ordinary API calls.
        RateLimiter::for('uploads', fn (Request $request) => Limit::perMinute(600)->by($request->user()?->id ?: $request->ip()));
    }
}
