<?php

namespace App\Providers;

use App\Messaging\MessagingChannel;
use App\Messaging\WaMeChannel;
use App\Models\User;
use App\Policies\ShopReportPolicy;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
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
        // Browsers draw number and date fields in the page language's digits; the brand uses 0-9 everywhere.
        TextInput::configureUsing(fn (TextInput $input) => $input->extraInputAttributes(fn () => in_array($input->getType(), ['number', 'tel'], true) ? ['lang' => 'en-GB'] : [], merge: true));
        DatePicker::configureUsing(fn (DatePicker $input) => $input->extraInputAttributes(['lang' => 'en-GB'], merge: true));

        Schema::configureUsing(fn (Schema $schema) => $schema->defaultDateDisplayFormat('Y-m-d')->defaultDateTimeDisplayFormat('Y-m-d H:i'));

        // Filament prints a "0" badge on the filter button; theme.css hides it while no filter is active.
        Table::configureUsing(fn (Table $table) => $table->emptyStateIcon(Heroicon::OutlinedInbox)
            ->defaultDateDisplayFormat('Y-m-d')->defaultDateTimeDisplayFormat('Y-m-d H:i')->filtersTriggerAction(
                fn (Action $action) => $action->extraAttributes(fn () => ['data-idle' => $table->getActiveFiltersCount() ? null : 'true'])
            ));

        Gate::define('view-reports', fn (User $user) => ShopReportPolicy::viewReports($user));

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(240)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(10)->by($request->ip()),
            Limit::perMinute(5)->by((string) $request->input('phone')),
        ]);
        RateLimiter::for('pin', fn (Request $request) => Limit::perMinute(5)->by((string) $request->user()?->id));
        RateLimiter::for('public', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));
    }
}
