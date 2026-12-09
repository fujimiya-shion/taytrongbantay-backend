<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Port\Out\Notification;

use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;

interface RegistrationResultNotifierInterface
{
    /**
     * Báo cho người đăng ký: tài khoản đã được duyệt (kèm loại tài khoản Admin đã chọn), đăng nhập được.
     */
    public function sendApproved(User|Mentor $account): void;

    /**
     * Báo cho người đăng ký: đăng ký bị từ chối, kèm lý do Admin nhập.
     */
    public function sendRejected(User|Mentor $account, string $reason): void;
}
