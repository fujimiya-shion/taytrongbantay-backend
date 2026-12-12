<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Command;

use App\Module\Identity\Domain\Enum\AccountType;
use App\Shared\Command\BaseCommand;
use SensitiveParameter;

final readonly class ResetPasswordCommand extends BaseCommand
{
    public function __construct(
        public string $token,
        public string $email,
        public AccountType $accountType,
        #[SensitiveParameter] public string $password,
    ) {}
}
