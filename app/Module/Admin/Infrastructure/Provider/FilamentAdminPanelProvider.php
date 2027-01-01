<?php

namespace App\Module\Admin\Infrastructure\Provider;

use App\Module\Identity\Inbound\Filament\Page\AccountAvatar;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class FilamentAdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        $adminPath = config('admin.path');

        return $panel
            ->default()
            ->id('admin')
            ->path($adminPath)
            ->authGuard('admin')
            ->login()
            ->profile(AccountAvatar::class, isSimple: false)
            ->colors([
                'primary' => Color::Amber,
            ])
            // Resource Filament nằm trong module (Inbound/Filament/Resource), không dùng app/Filament.
            ->discoverResources(in: module_path('Admin', 'Inbound/Filament/Resource'), for: 'App\Module\Admin\Inbound\Filament\Resource')
            ->discoverResources(in: module_path('Catalog', 'Inbound/Filament/Resource'), for: 'App\Module\Catalog\Inbound\Filament\Resource')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            // Màn Filament của từng module nằm trong Inbound/Filament của module đó.
            ->discoverPages(in: app_path('Module/Identity/Inbound/Filament/Page'), for: 'App\Module\Identity\Inbound\Filament\Page')
            ->discoverPages(in: app_path('Module/Catalog/Inbound/Filament/Page'), for: 'App\Module\Catalog\Inbound\Filament\Page')
            ->pages([
                Dashboard::class,
            ])
            // Thứ tự nhóm menu; nhóm phân quyền luôn ở cuối.
            ->navigationGroups([
                NavigationGroup::make(fn (): string => __('admin::navigation.groups.accounts')),
                NavigationGroup::make(fn (): string => __('admin::navigation.groups.catalog')),
                NavigationGroup::make(fn (): string => __('admin::navigation.groups.access_control')),
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
            ->plugins([
                FilamentShieldPlugin::make()
                    ->navigationGroup(fn (): string => __('admin::navigation.groups.access_control')),
            ])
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
                Authenticate::class,
            ]);
    }
}
