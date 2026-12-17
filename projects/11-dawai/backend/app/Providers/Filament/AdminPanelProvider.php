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
            ->brandName('دوائي')
            ->brandLogo(asset('brand/logo.svg'))
            ->darkModeBrandLogo(asset('brand/logo-on-dark.svg'))
            ->brandLogoHeight('2.5rem')
            ->favicon(asset('favicon.svg'))
            ->darkMode(true)
            ->defaultAvatarProvider(LocalAvatarProvider::class)
            ->font('IBM Plex Sans Arabic', url: asset('fonts/fonts.css'), provider: LocalFontProvider::class)
            // Generated palettes with brand shades pinned: 600 (buttons, white text) is always ≥ 4.5:1 contrast.
            ->colors([
                'primary' => array_replace(Color::hex('#0F766E'), [500 => '#0F766E', 600 => '#005C54', 700 => '#004841', 800 => '#003A35']),
                'warning' => array_replace(Color::Amber, [500 => '#F59E0B', 600 => '#B45309']),
                'danger' => array_replace(Color::Red, [600 => '#B91C1C']),
                'success' => array_replace(Color::Green, [600 => '#15803D']),
                'info' => array_replace(Color::Blue, [600 => '#1D4ED8']),
                'gray' => Color::Slate,
            ])
            ->navigationGroups([
                NavigationGroup::make('daily')->label(fn () => __('admin.nav.daily')),
                NavigationGroup::make('stock')->label(fn () => __('admin.nav.stock')),
                NavigationGroup::make('exchange')->label(fn () => __('admin.nav.exchange')),
                NavigationGroup::make('reports')->label(fn () => __('admin.nav.reports')),
                NavigationGroup::make('catalog')->label(fn () => __('admin.nav.catalog')),
                NavigationGroup::make('network')->label(fn () => __('admin.nav.network')),
                NavigationGroup::make('settings')->label(fn () => __('admin.nav.settings')),
            ])
            ->sidebarCollapsibleOnDesktop()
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
