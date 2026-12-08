<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Command;

use App\Shared\Command\BaseCommand;

final readonly class ResendVerificationEmailCommand extends BaseCommand
{
    public function __construct(
        public string $email,
        // Dùng cho giới hạn số lần gửi lại (theo email + IP).
        public string $ip,
    ) {}
}
