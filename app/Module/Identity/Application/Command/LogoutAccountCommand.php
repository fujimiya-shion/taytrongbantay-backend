<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Command;

use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use App\Shared\Command\BaseCommand;

final readonly class LogoutAccountCommand extends BaseCommand
{
    public function __construct(
        // Tài khoản đang đăng nhập (lấy từ token Sanctum của request).
        public User|Mentor $account,
    ) {}
}
