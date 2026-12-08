<?php

declare(strict_types=1);

namespace App\Module\Identity\Infrastructure\Notification;

use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use App\Module\Identity\Domain\Port\Out\Notification\EmailVerificationNotifierInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

final class MailEmailVerificationNotifier implements EmailVerificationNotifierInterface
{
    public const VERIFY_ROUTE = 'api.identity.auth.email.verify';

    public function sendVerificationLink(User|Mentor $account): void
    {
        $expireMinutes = (int) config('identity.email_verification.expire_minutes', 60 * 24);

        // Ký link ngay lúc gửi (trước khi vào queue) nên 24 giờ tính từ lúc yêu cầu gửi.
        $apiUrl = URL::temporarySignedRoute(self::VERIFY_ROUTE, Carbon::now()->addMinutes($expireMinutes), [
            'type' => ($account instanceof User ? AccountType::Youth : AccountType::Mentor)->value,
            'id' => $account->getKey(),
            'hash' => sha1((string) $account->email),
        ]);

        $frontendUrl = (string) config('identity.email_verification.frontend_url');
        $link = $frontendUrl === ''
            ? $apiUrl
            : $frontendUrl.(str_contains($frontendUrl, '?') ? '&' : '?').'url='.rawurlencode($apiUrl);

        $account->notify(new VerifyEmailNotification($link, intdiv($expireMinutes, 60)));
    }
}
