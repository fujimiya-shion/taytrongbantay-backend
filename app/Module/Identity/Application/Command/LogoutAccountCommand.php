<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Command;

use App\Module\Identity\Domain\Enum\AccountType;
use App\Shared\Command\BaseCommand;

final readonly class LogoutAccountCommand extends BaseCommand
{
    public function __construct(
        // Suy ra từ token đang đăng nhập, client không gửi lên.
        public AccountType $accountType,
        public int $accountId,
        // Token Sanctum đang dùng; null khi request không xác thực bằng token lưu trong DB.
        public ?int $tokenId,
    ) {}
}
