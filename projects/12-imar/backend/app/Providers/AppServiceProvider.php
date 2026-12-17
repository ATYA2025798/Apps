<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)->by($request->user()?->getKey() ? class_basename($request->user()).':'.$request->user()->getKey() : $request->ip()));
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(10)->by($request->ip()),
            Limit::perMinute(5)->by((string) $request->input('phone')),
        ]);
        // Owner codes are short: strict limits per IP and per file number against guessing.
        RateLimiter::for('owner-login', fn (Request $request) => [
            Limit::perMinute(10)->by($request->ip()),
            Limit::perHour(10)->by('file:'.strtoupper((string) $request->input('file_number'))),
        ]);
        // Photo chunks: 5 photos × a few chunks, retried after reconnecting.
        RateLimiter::for('photos', fn (Request $request) => Limit::perMinute(300)->by((string) $request->user()?->getKey()));
    }
}
