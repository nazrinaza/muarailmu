<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Dashboard;
use App\Filament\Support\InitialAvatar;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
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
    /** Color::hex() memilih biru terang untuk butang, jadi skala jenama ditulis penuh. */
    private const MUARA = [
        50 => '#F2F5F8', 100 => '#E1E8EF', 200 => '#C3D0DD', 300 => '#97ACC0', 400 => '#64809B', 500 => '#3F5F7E',
        600 => '#1F374F', 700 => '#1A2F45', 800 => '#12243A', 900 => '#0E1C2E', 950 => '#091320',
    ];

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->profile()
            ->multiFactorAuthentication(
                [AppAuthentication::make()->recoverable()->brandName('Muara Ilmu')],
                isRequired: ! app()->environment('local', 'testing'),
            )
            ->brandName('Muara Ilmu')
            ->brandLogo(fn () => view('filament.brand'))
            ->renderHook(PanelsRenderHook::SIMPLE_LAYOUT_START, fn () => view('filament.login-logo'))
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->font('Hanken Grotesk', provider: LocalFontProvider::class)
            ->favicon(asset('favicon.svg'))
            ->colors(['primary' => self::MUARA, 'warning' => Color::hex('#C8A241')])
            ->darkMode(false)
            ->defaultAvatarProvider(InitialAvatar::class)
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->pages([Dashboard::class])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([Authenticate::class]);
    }
}
