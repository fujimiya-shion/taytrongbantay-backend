<?php

declare(strict_types=1);

namespace App\Module\Identity\Infrastructure\Messaging\Listener;

use App\Module\Identity\Domain\Event\MentorRegistered;
use App\Module\Identity\Domain\Event\UserRegistered;
use App\Module\Identity\Domain\Port\Out\Notification\EmailVerificationNotifierInterface;

/**
 * Đăng ký xong (Thiếu niên hoặc ACHD) thì gửi email xác thực. Email đi qua queue.
 */
class SendEmailVerificationNotification
{
    public function __construct(
        private readonly EmailVerificationNotifierInterface $notifier,
    ) {}

    public function handle(UserRegistered|MentorRegistered $event): void
    {
        $this->notifier->sendVerificationLink($event instanceof UserRegistered ? $event->user : $event->mentor);
    }
}
