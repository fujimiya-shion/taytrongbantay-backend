<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Command;

use App\Module\Identity\Domain\Enum\AccountType;
use App\Shared\Command\BaseCommand;

final readonly class VerifyEmailCommand extends BaseCommand
{
    public function __construct(
        // Youth = bảng users, Mentor = bảng mentors.
        public AccountType $accountType,
        public int $accountId,
        // sha1 của email lúc gửi link: đổi email thì link cũ hết tác dụng.
        public string $hash,
        // Chữ ký đúng nhưng đã quá 24 giờ.
        public bool $linkExpired,
    ) {}
}
