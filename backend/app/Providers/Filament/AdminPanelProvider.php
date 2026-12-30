<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Dashboard;
use App\Filament\Resources\MediaAssets\Pages\EditMediaAsset;
use App\Filament\Resources\MediaAssets\Pages\ListMediaAssets;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Http\Middleware\AdminLinkPreview;
use Filament\Auth\Pages\Login;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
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
            ->path('quan-tri')
            ->loginRouteSlug('dang-nhap')
            ->sidebarWidth('15rem')
            ->maxContentWidth(Width::Full)
            ->login()
            ->databaseTransactions()
            ->brandName('Ngọc Thủy Tiên')
            ->brandLogo(asset('images/logo-ngoc-thuy-tien.png'))
            ->brandLogoHeight('8rem')
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('filament.media-assets.copy-script'), scopes: [ListMediaAssets::class, EditMediaAsset::class])
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('filament.topbar-mark-style'))
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('filament.form-action-spacing'))
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('filament.tab-arrow-keys'))
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('filament.orders.compact-spacing'), scopes: ListOrders::class)
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('filament.link-preview-meta', AdminLinkPreview::meta(request())), scopes: Login::class)
            ->renderHook(PanelsRenderHook::TOPBAR_START, fn () => view('filament.topbar-mark'))
            ->renderHook(PanelsRenderHook::PAGE_START, fn () => view('filament.admin-quick-actions'), scopes: Dashboard::class)
            ->colors([
                // Match the brand mark's deep red while keeping a full accessible shade palette.
                'primary' => Color::hex('#9F111D'),
            ])
            ->navigationGroups([
                'Vận hành đơn hàng',
                'Nội dung',
                'Khách hàng',
                'Cài đặt chung',
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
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
            ->authMiddleware([
                // Filament Authenticate plus Open Graph pages for link-preview crawlers.
                AdminLinkPreview::class,
            ]);
    }
}
