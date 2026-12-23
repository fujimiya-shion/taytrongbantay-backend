<?php

declare(strict_types=1);

namespace App\Module\Identity\Infrastructure\Provider;

use App\Module\Identity\Inbound\Filament\Page\AccountAvatar;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Panel Filament của ACHD (US-02.09 #40): guard `mentor` (provider `mentors`), chỉ Mentor Active được vào
 * (Mentor::canAccessPanel). Không dùng Shield: ACHD không có role, chỉ xem / sửa tài nguyên của mình.
 * Màn hình của ACHD (bộ câu hỏi, thư viện, gán game, phòng...) đăng ký vào panel này khi có.
 */
class FilamentMentorPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('mentor')
            ->path(config('identity.mentor_panel.path'))
            ->authGuard('mentor')
            ->login()
            ->profile(AccountAvatar::class, isSimple: false)
            ->colors([
                'primary' => Color::Sky,
            ])
            ->pages([
                Dashboard::class,
            ])
            ->widgets([
                AccountWidget::class,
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
