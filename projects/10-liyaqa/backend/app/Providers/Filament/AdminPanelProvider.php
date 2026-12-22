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
            ->brandName('لياقة')
            ->brandLogo(asset('brand/logo.svg'))
            ->darkModeBrandLogo(asset('brand/logo-on-dark.svg'))
            ->brandLogoHeight('2.5rem')
            ->favicon(asset('favicon.svg'))
            ->darkMode(true)
            ->defaultAvatarProvider(LocalAvatarProvider::class)
            // The theme file imports the font faces and carries the panel styles (docs/DESIGN.md).
            ->font('Cairo', url: asset('ui/theme.css').'?v='.filemtime(public_path('ui/theme.css')), provider: LocalFontProvider::class)
            ->renderHook(PanelsRenderHook::SIMPLE_LAYOUT_START, fn () => view('filament.hooks.login-scene'))
            ->sidebarWidth('16.25rem')
            ->maxContentWidth('full')
            ->colors([
                'primary' => array_replace(Color::hex('#15803d'), [500 => '#2f9a55', 600 => '#15803d', 700 => '#0f6330']),
                'warning' => array_replace(Color::hex('#B45309'), [600 => '#B45309']),
                'danger' => array_replace(Color::hex('#B91C1C'), [600 => '#B91C1C']),
                'success' => array_replace(Color::hex('#047857'), [600 => '#047857']),
                'info' => array_replace(Color::hex('#1D4ED8'), [600 => '#1D4ED8']),
                'gray' => Color::Zinc,
            ])
            ->navigationGroups([
                NavigationGroup::make('members')->label(fn () => __('admin.nav.members')),
                NavigationGroup::make('door')->label(fn () => __('admin.nav.door')),
                NavigationGroup::make('classes')->label(fn () => __('admin.nav.classes')),
                NavigationGroup::make('reports')->label(fn () => __('admin.nav.reports')),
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
