<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Command;

use App\Shared\Command\BaseCommand;

final readonly class LoginAccountCommand extends BaseCommand
{
    public function __construct(
        public string $email,
        public string $password,
        // Dùng cho khoá tạm sau 5 lần sai trong 15 phút (theo email + IP).
        public string $ip,
    ) {}
}
