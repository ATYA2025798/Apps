<?php

namespace App\Providers;

use App\Messaging\MessagingChannel;
use App\Messaging\WaMeChannel;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(MessagingChannel::class, WaMeChannel::class);
    }

    public function boot(): void
    {
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(10)->by($request->ip()),
            Limit::perMinute(5)->by((string) $request->input('phone')),
        ]);
        // Public tracking page / quote decision: tokens are 32 random characters; this only slows down abuse.
        RateLimiter::for('public', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));
        // Lock-code reveals: a handful per minute is plenty for a real technician.
        RateLimiter::for('reveal', fn (Request $request) => Limit::perMinute(6)->by($request->user()?->id ?: $request->ip()));
    }
}
