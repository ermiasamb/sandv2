<?php

namespace App\Providers\Filament;

use App\Filament\Portal\Pages\Dashboard;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class PortalPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('portal')->path('portal')->login()->profile(isSimple: false)->authGuard('web')
            ->brandName('Field Service | Client portal')->brandLogo(fn () => view('filament.brand', ['portal' => true]))->brandLogoHeight('2rem')
            ->colors(['primary' => Color::Blue, 'gray' => Color::Slate, 'danger' => Color::Rose, 'warning' => Color::Amber, 'success' => Color::Emerald])
            ->font('Inter', url: '/css/fonts.css', provider: \Filament\FontProviders\LocalFontProvider::class)->defaultThemeMode(ThemeMode::Light)->viteTheme('resources/css/filament/portal/theme.css')
            ->maxContentWidth(Width::Full)->sidebarCollapsibleOnDesktop()->sidebarWidth('15rem')
            ->databaseNotifications()->databaseNotificationsPolling('30s')
            ->discoverResources(in: app_path('Filament/Portal/Resources'), for: 'App\\Filament\\Portal\\Resources')
            ->discoverPages(in: app_path('Filament/Portal/Pages'), for: 'App\\Filament\\Portal\\Pages')
            ->pages([Dashboard::class])
            ->middleware([EncryptCookies::class, AddQueuedCookiesToResponse::class, StartSession::class, AuthenticateSession::class, ShareErrorsFromSession::class, VerifyCsrfToken::class, SubstituteBindings::class, DisableBladeIconComponents::class, DispatchServingFilamentEvent::class])
            ->authMiddleware([Authenticate::class]);
    }
}
