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
            ->brandName('مولّدي')
            ->brandLogo(asset('brand/logo.svg'))
            ->darkModeBrandLogo(asset('brand/logo-on-dark.svg'))
            ->brandLogoHeight('2.5rem')
            ->favicon(asset('favicon.svg'))
            ->darkMode(true)
            ->defaultAvatarProvider(LocalAvatarProvider::class)
            // The theme file carries both the font faces and the panel styles (docs/DESIGN.md).
            ->font('IBM Plex Sans Arabic', url: asset('mw/theme.css').'?v='.filemtime(public_path('mw/theme.css')), provider: LocalFontProvider::class)
            ->renderHook(PanelsRenderHook::TOPBAR_LOGO_AFTER, fn () => view('filament.hooks.power'))
            ->renderHook(PanelsRenderHook::SIMPLE_LAYOUT_START, fn () => view('filament.hooks.login-scene'))
            ->sidebarWidth('16.25rem')
            ->maxContentWidth('full')
            // Brand navy pinned at 600 (buttons, white text 10.36:1); yellow accent used for warnings/highlights.
            ->colors([
                'primary' => array_replace(Color::hex('#1E3A8A'), [500 => '#3252A4', 600 => '#1E3A8A', 700 => '#1E3A8A', 800 => '#0C2271']),
                'warning' => array_replace(Color::Amber, [600 => '#B45309']),
                'danger' => array_replace(Color::Red, [600 => '#B91C1C']),
                'success' => array_replace(Color::Green, [600 => '#15803D']),
                'info' => array_replace(Color::Sky, [600 => '#0369A1']),
                'gray' => Color::Slate,
            ])
            ->navigationGroups([
                NavigationGroup::make('daily')->label(fn () => __('admin.nav.daily')),
                NavigationGroup::make('billing')->label(fn () => __('admin.nav.billing')),
                NavigationGroup::make('network')->label(fn () => __('admin.nav.network')),
                NavigationGroup::make('costs')->label(fn () => __('admin.nav.costs')),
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
