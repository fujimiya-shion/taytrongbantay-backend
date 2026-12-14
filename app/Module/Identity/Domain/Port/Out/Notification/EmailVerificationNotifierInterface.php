<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Port\Out\Notification;

use App\Module\Identity\Domain\Enum\AccountType;
use Illuminate\Contracts\Auth\Authenticatable;

interface EmailVerificationNotifierInterface
{
    /**
     * Gửi email chứa link xác thực (đã ký, hết hạn theo identity.email_verification.expire_minutes) tới tài khoản.
     * Loại tài khoản cho biết link trỏ tới bảng users hay mentors.
     */
    public function sendVerificationLink(AccountType $accountType, Authenticatable $account): void;
}
