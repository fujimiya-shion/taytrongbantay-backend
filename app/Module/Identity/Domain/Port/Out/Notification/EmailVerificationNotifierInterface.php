<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Port\Out\Notification;

use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;

interface EmailVerificationNotifierInterface
{
    /**
     * Gửi email chứa link xác thực (đã ký, hết hạn sau 24 giờ) tới tài khoản.
     */
    public function sendVerificationLink(User|Mentor $account): void;
}
