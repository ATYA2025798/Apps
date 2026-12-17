<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Filament\Support\LocalAvatarProvider;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class)
            ->brandName('صيانتي')
            ->brandLogo(asset('brand/logo.svg'))
            ->darkModeBrandLogo(asset('brand/logo-on-dark.svg'))
            ->brandLogoHeight('2.5rem')
            ->favicon(asset('favicon.svg'))
            ->darkMode(true)
            ->defaultAvatarProvider(LocalAvatarProvider::class)
            ->font('IBM Plex Sans Arabic', url: asset('fonts/fonts.css'), provider: LocalFontProvider::class)
            ->colors([
                'primary' => Color::Slate, // brand primary #334155 = slate-700
                'warning' => Color::hex('#B45309'),
                'danger' => Color::hex('#B91C1C'),
                'success' => Color::hex('#15803D'),
                'info' => Color::hex('#6D28D9'),
                'gray' => Color::Zinc,
                'accent' => Color::hex('#06B6D4'),
            ])
            ->navigationGroups([
                NavigationGroup::make('workshop')->label(fn () => __('admin.nav.workshop')),
                NavigationGroup::make('people')->label(fn () => __('admin.nav.people')),
                NavigationGroup::make('store')->label(fn () => __('admin.nav.store')),
                NavigationGroup::make('settings')->label(fn () => __('admin.nav.settings')),
            ])
            ->sidebarCollapsibleOnDesktop()
            ->globalSearchKeyBindings(['ctrl+k', 'mod+k'])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
