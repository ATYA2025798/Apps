<?php

namespace App\Providers;

use App\Messaging\MessagingChannel;
use App\Messaging\WaMeChannel;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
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
        Gate::define('view-reports', fn (User $user) => $user->is_active && $user->isStaff());
        Gate::define('manage-settings', fn (User $user) => $user->is_active && $user->isAdmin());

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(240)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(10)->by($request->ip()),
            Limit::perMinute(5)->by((string) $request->input('phone')),
        ]);
    }
}
