<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Command;

use App\Module\Identity\Domain\Enum\AccountType;
use App\Shared\Command\BaseCommand;

final readonly class RegisterAccountCommand extends BaseCommand
{
    public function __construct(
        public string $fullName,
        public string $email,
        public AccountType $accountType,
        public ?int $churchId,
        public ?string $churchOther,
        public string $birthDate,
        public string $password,
    ) {}
}
