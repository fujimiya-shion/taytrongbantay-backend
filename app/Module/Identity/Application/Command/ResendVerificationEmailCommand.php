<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Command;

use App\Module\Identity\Domain\Enum\AccountType;
use App\Shared\Command\BaseCommand;

final readonly class ResendVerificationEmailCommand extends BaseCommand
{
    public function __construct(
        public string $email,
        // users và mentors là 2 bảng riêng nên email có thể trùng: loại tài khoản quyết định tìm ở bảng nào.
        public AccountType $accountType,
        // Dùng cho giới hạn số lần gửi lại (theo email + loại tài khoản + IP).
        public string $ip,
    ) {}
}
