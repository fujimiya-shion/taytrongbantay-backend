<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Port\Out\Notification;

use App\Module\Identity\Domain\Enum\AccountType;
use Illuminate\Foundation\Auth\User as Authenticatable;

interface PasswordResetNotifierInterface
{
    /**
     * Gửi email chứa link đặt lại mật khẩu (token do password broker tạo) tới tài khoản.
     */
    public function sendResetLink(
        Authenticatable $account,
        string $token,
        AccountType $accountType,
        string $broker,
    ): void;
}
