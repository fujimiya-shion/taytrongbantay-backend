<?php

declare(strict_types=1);

namespace App\Module\Identity\Infrastructure\Notification;

use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use App\Module\Identity\Domain\Port\Out\Notification\PasswordResetNotifierInterface;

final class MailPasswordResetNotifier implements PasswordResetNotifierInterface
{
    public function sendResetLink(User|Mentor $account, string $token): void
    {
        // Trang frontend nhận token để gọi POST /api/v1/auth/reset-password.
        $frontendUrl = (string) config('identity.password_reset.frontend_url');
        if ($frontendUrl === '') {
            $frontendUrl = url('/reset-password');
        }

        $link = $frontendUrl.(str_contains($frontendUrl, '?') ? '&' : '?').http_build_query([
            'token' => $token,
            'email' => $account->getEmailForPasswordReset(),
        ]);

        $broker = $account instanceof Mentor ? 'mentors' : 'users';
        $expireMinutes = (int) config("auth.passwords.{$broker}.expire", 60);

        $account->notify(new ResetPasswordNotification($link, $expireMinutes));
    }
}
