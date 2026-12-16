<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentView;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName('MebelShop ?????')
            ->brandLogo(fn (): HtmlString => new HtmlString(
                '<span style="display:inline-flex;align-items:center;gap:10px;text-decoration:none;">'
                . '<span style="width:34px;height:34px;border-radius:10px;background:#8C472B;color:#ffffff;font-family:Manrope,Inter,sans-serif;font-weight:800;font-size:15px;display:inline-flex;align-items:center;justify-content:center;box-shadow:0 2px 6px rgba(140,71,43,0.28);">M</span>'
                . '<span style="font-family:Manrope,Inter,sans-serif;font-weight:700;font-size:18px;letter-spacing:-0.02em;">MebelShop</span>'
                . '<span style="font-size:11px;font-weight:600;padding:2px 8px;border-radius:999px;background:#EFE2D3;color:#733820;">?????</span>'
                . '</span>'
            ))
            ->brandLogoHeight('2.25rem')
            ->font('Inter')
            ->colors([
                'primary' => [
                    50 => '247, 239, 234',
                    100 => '239, 226, 211',
                    200 => '223, 197, 170',
                    300 => '200, 159, 122',
                    400 => '163, 86, 56',
                    500 => '140, 71, 43',
                    600 => '115, 56, 32',
                    700 => '92, 44, 25',
                    800 => '74, 36, 21',
                    900 => '61, 30, 18',
                    950 => '36, 17, 10',
                ],
                'gray' => Color::Stone,
            ])
            ->sidebarCollapsibleOnDesktop()
            ->navigationGroups([
                NavigationGroup::make('??????'),
                NavigationGroup::make('???????'),
                NavigationGroup::make('?????'),
                NavigationGroup::make('????????? ? ???????'),
                NavigationGroup::make('???????????? ? ???????'),
                NavigationGroup::make('?????????? (????)'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                Widgets\AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }

    public function boot(): void
    {
        FilamentView::registerRenderHook(
            'panels::head.end',
            fn (): string => <<<'HTML'
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
<style>
    .fi-header-heading,
    .fi-section-header-heading,
    .fi-simple-header-heading,
    .fi-modal-heading {
        font-family: 'Manrope', 'Inter', system-ui, sans-serif !important;
        letter-spacing: -0.015em;
    }

    html:not(.dark) body.fi-body {
        background-color: #FAF7F2 !important;
        color: #231F1E;
    }

    html:not(.dark) .fi-sidebar {
        background-color: #F2ECE4 !important;
        border-right: 1px solid #E6DFD5 !important;
    }

    html:not(.dark) .fi-sidebar-header {
        background-color: #F2ECE4 !important;
        border-bottom: 1px solid #E6DFD5 !important;
    }

    html:not(.dark) .fi-topbar > nav {
        background-color: rgba(255, 255, 255, 0.92) !important;
        backdrop-filter: blur(8px);
        border-bottom: 1px solid #E6DFD5 !important;
        box-shadow: none !important;
    }

    html:not(.dark) .fi-sidebar-item-active > a {
        background-color: #EFE2D3 !important;
        color: #733820 !important;
    }

    html:not(.dark) .fi-sidebar-item-active > a svg,
    html:not(.dark) .fi-sidebar-item-active > a span {
        color: #733820 !important;
    }

    html:not(.dark) .fi-sidebar-item > a:hover {
        background-color: rgba(239, 226, 211, 0.55) !important;
    }

    html:not(.dark) .fi-section,
    html:not(.dark) .fi-ta-ctn,
    html:not(.dark) .fi-wi-stats-overview-stat,
    html:not(.dark) .fi-wi-chart,
    html:not(.dark) .fi-simple-main {
        background-color: #FFFFFF !important;
        border-color: #E6DFD5 !important;
        border-radius: 1rem !important;
        box-shadow: 0 2px 10px rgba(35, 31, 30, 0.035) !important;
    }

    html:not(.dark) .fi-ta-header-ctn,
    html:not(.dark) .fi-ta-table thead tr {
        background-color: #FAF7F2 !important;
    }

    html:not(.dark) .fi-btn {
        border-radius: 0.75rem !important;
    }

    html.dark body.fi-body {
        background-color: #171413 !important;
    }

    html.dark .fi-sidebar,
    html.dark .fi-sidebar-header {
        background-color: #231F1E !important;
        border-color: #3B3532 !important;
    }

    html.dark .fi-topbar > nav {
        background-color: rgba(35, 31, 30, 0.92) !important;
        border-color: #3B3532 !important;
    }

    html.dark .fi-section,
    html.dark .fi-ta-ctn,
    html.dark .fi-wi-stats-overview-stat,
    html.dark .fi-wi-chart,
    html.dark .fi-simple-main {
        background-color: #231F1E !important;
        border-color: #3B3532 !important;
        border-radius: 1rem !important;
    }
</style>
HTML
        );

        FilamentView::registerRenderHook(
            'panels::user-menu.before',
            fn (): string => '<a href="' . e(url('/')) . '" target="_blank" style="display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:999px;background:#F7EFEA;border:1px solid #E6DFD5;color:#733820;font-size:12px;font-weight:600;text-decoration:none;margin-right:8px;">??????? ??????? ?</a>'
        );
    }
}