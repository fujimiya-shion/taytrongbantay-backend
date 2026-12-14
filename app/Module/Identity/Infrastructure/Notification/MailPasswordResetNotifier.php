<?php

declare(strict_types=1);

namespace App\Module\Identity\Infrastructure\Notification;

use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Port\Out\Notification\PasswordResetNotifierInterface;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Notification;

final class MailPasswordResetNotifier implements PasswordResetNotifierInterface
{
    public function sendResetLink(
        Authenticatable $account,
        string $token,
        AccountType $accountType,
        string $broker,
    ): void {
        // Trang frontend nhận token để gọi POST /api/v1/auth/reset-password.
        $frontendUrl = (string) config('identity.password_reset.frontend_url');
        if ($frontendUrl === '') {
            $frontendUrl = url('/reset-password');
        }

        $link = $frontendUrl.(str_contains($frontendUrl, '?') ? '&' : '?').http_build_query([
            'token' => $token,
            'email' => $account->getEmailForPasswordReset(),
            'account_type' => $accountType->value,
        ]);

        $expireMinutes = (int) config("auth.passwords.{$broker}.expire", 60);

        Notification::send($account, new ResetPasswordNotification($link, $expireMinutes));
    }
}
