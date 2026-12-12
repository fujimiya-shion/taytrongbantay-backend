<?php

declare(strict_types=1);

namespace App\Module\Identity\Infrastructure\Notification;

use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Port\Out\Notification\EmailVerificationNotifierInterface;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

final class MailEmailVerificationNotifier implements EmailVerificationNotifierInterface
{
    public const VERIFY_ROUTE = 'api.identity.auth.email.verify';

    public function sendVerificationLink(AccountType $accountType, Authenticatable $account): void
    {
        $expireMinutes = (int) config('identity.email_verification.expire_minutes');

        // Ký link ngay lúc gửi (trước khi vào queue) nên thời hạn tính từ lúc yêu cầu gửi.
        $apiUrl = URL::temporarySignedRoute(self::VERIFY_ROUTE, Carbon::now()->addMinutes($expireMinutes), [
            'type' => $accountType->value,
            'id' => $account->getAuthIdentifier(),
            'hash' => sha1((string) $account->email),
        ]);

        $frontendUrl = (string) config('identity.email_verification.frontend_url');
        $link = $frontendUrl === ''
            ? $apiUrl
            : $frontendUrl.(str_contains($frontendUrl, '?') ? '&' : '?').'url='.rawurlencode($apiUrl);

        Notification::send($account, new VerifyEmailNotification($link, intdiv($expireMinutes, 60)));
    }
}
