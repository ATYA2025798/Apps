<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Dashboard;
use App\Filament\Support\LocalAvatarProvider;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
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
            ->brandName('دكاني')
            ->brandLogo(asset('brand/logo.svg'))
            ->darkModeBrandLogo(asset('brand/logo-on-dark.svg'))
            ->brandLogoHeight('2.5rem')
            ->favicon(asset('favicon.svg'))
            ->darkMode(true)
            ->defaultAvatarProvider(LocalAvatarProvider::class)
            // The theme file imports the font faces and carries the panel styles (docs/DESIGN.md).
            ->font('Tajawal', url: asset('ui/theme.css').'?v='.filemtime(public_path('ui/theme.css')), provider: LocalFontProvider::class)
            ->renderHook(PanelsRenderHook::SIMPLE_LAYOUT_START, fn () => view('filament.hooks.login-scene'))
            ->sidebarWidth('16.25rem')
            ->maxContentWidth('full')
            // Generated palettes with brand shades pinned: 600 (buttons, white text) is always ≥ 4.5:1 contrast.
            ->colors([
                'primary' => array_replace(Color::hex('#EA580C'), [500 => '#EA580C', 600 => '#B14514', 700 => '#903912', 800 => '#722C0E']),
                'warning' => array_replace(Color::Amber, [600 => '#A16207']),
                'danger' => array_replace(Color::Red, [600 => '#B91C1C']),
                'success' => array_replace(Color::Green, [600 => '#15803D']),
                'info' => array_replace(Color::Blue, [600 => '#1D4ED8']),
                'gray' => Color::Slate,
            ])
            ->navigationGroups([
                NavigationGroup::make('daily')->label(fn () => __('admin.nav.daily')),
                NavigationGroup::make('catalog')->label(fn () => __('admin.nav.catalog')),
                NavigationGroup::make('stock')->label(fn () => __('admin.nav.stock')),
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
