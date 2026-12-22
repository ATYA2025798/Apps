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
            ->brandName('إعمار')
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
            ->colors([
                // brand/tokens.json — terracotta primary; damage levels and stages have their own tones.
                'primary' => array_replace(Color::hex('#9a3412'), [500 => '#b4441c', 600 => '#9a3412', 700 => '#7a280d']),
                'warning' => array_replace(Color::hex('#B45309'), [600 => '#B45309']),
                'danger' => array_replace(Color::hex('#B91C1C'), [600 => '#B91C1C']),
                'success' => array_replace(Color::hex('#15803D'), [600 => '#15803D']),
                'info' => array_replace(Color::hex('#1D4ED8'), [600 => '#1D4ED8']),
                'violet' => array_replace(Color::hex('#6D28D9'), [600 => '#6D28D9']),
                'teal' => array_replace(Color::hex('#0F766E'), [600 => '#0F766E']),
                'rose' => array_replace(Color::hex('#7F1D1D'), [600 => '#7F1D1D']),
                'lime' => array_replace(Color::hex('#4D7C0F'), [600 => '#4D7C0F']),
                'orange' => array_replace(Color::hex('#C2410C'), [600 => '#C2410C']),
                'stone' => array_replace(Color::hex('#44403C'), [600 => '#44403C']),
                'gray' => Color::Stone,
            ])
            ->navigationGroups([
                NavigationGroup::make('field')->label(fn () => __('admin.nav.field')),
                NavigationGroup::make('cases')->label(fn () => __('admin.nav.cases')),
                NavigationGroup::make('reports')->label(fn () => __('admin.nav.reports')),
                NavigationGroup::make('setup')->label(fn () => __('admin.nav.setup')),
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
