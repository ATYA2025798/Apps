<?php

namespace App\Providers;

use App\Models\ActiveIngredient;
use App\Models\Dispense;
use App\Models\Medicine;
use App\Models\StockMovement;
use App\Models\User;
use App\Policies\CatalogPolicy;
use App\Policies\PharmacyRecordPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Gate::policy(Medicine::class, CatalogPolicy::class);
        Gate::policy(ActiveIngredient::class, CatalogPolicy::class);
        Gate::policy(StockMovement::class, PharmacyRecordPolicy::class);
        Gate::policy(Dispense::class, PharmacyRecordPolicy::class);

        // Network-wide reports (admin) or own-pharmacy reports (owner).
        Gate::define('view-reports', fn (User $user) => $user->is_active && ($user->isAdmin() || $user->isOwner()));
        Gate::define('manage-settings', fn (User $user) => $user->is_active && $user->isAdmin());

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(240)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(10)->by($request->ip()),
            Limit::perMinute(5)->by((string) $request->input('phone')),
        ]);
        RateLimiter::for('public', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));
    }
}
