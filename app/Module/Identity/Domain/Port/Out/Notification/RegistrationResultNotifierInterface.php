<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Port\Out\Notification;

use App\Module\Identity\Domain\Enum\AccountType;
use Illuminate\Contracts\Auth\Authenticatable;

interface RegistrationResultNotifierInterface
{
    /**
     * Báo cho người đăng ký: tài khoản đã được duyệt với loại tài khoản Admin đã chọn, đăng nhập được.
     */
    public function sendApproved(AccountType $accountType, Authenticatable $account): void;

    /**
     * Báo cho người đăng ký: đăng ký bị từ chối, kèm lý do Admin nhập.
     */
    public function sendRejected(Authenticatable $account, string $reason): void;
}
