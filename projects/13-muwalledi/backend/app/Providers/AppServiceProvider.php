<?php

namespace App\Providers;

use App\Messaging\MessagingChannel;
use App\Messaging\WaMeChannel;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Table;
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

        // Browsers draw number and date fields in the page language's digits; the brand uses 0-9 everywhere.
        TextInput::configureUsing(fn (TextInput $input) => $input->extraInputAttributes(fn () => in_array($input->getType(), ['number', 'tel'], true) ? ['lang' => 'en-GB'] : [], merge: true));
        DatePicker::configureUsing(fn (DatePicker $input) => $input->extraInputAttributes(['lang' => 'en-GB'], merge: true));
        DateTimePicker::configureUsing(fn (DateTimePicker $input) => $input->extraInputAttributes(['lang' => 'en-GB'], merge: true));

        // Filament prints a "0" badge on the filter button; theme.css hides it while no filter is active.
        Table::configureUsing(fn (Table $table) => $table->defaultNumberLocale('en')->filtersTriggerAction(
            fn (Action $action) => $action->extraAttributes(fn () => ['data-idle' => $table->getActiveFiltersCount() ? null : 'true'])
        ));

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(240)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(10)->by($request->ip()),
            Limit::perMinute(5)->by((string) $request->input('phone')),
        ]);
    }
}
