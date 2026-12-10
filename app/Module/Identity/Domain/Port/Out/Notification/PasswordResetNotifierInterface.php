<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Port\Out\Notification;

use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;

interface PasswordResetNotifierInterface
{
    /**
     * Gửi email chứa link đặt lại mật khẩu (token do password broker tạo, hết hạn sau 60 phút) tới tài khoản.
     */
    public function sendResetLink(User|Mentor $account, string $token): void;
}
