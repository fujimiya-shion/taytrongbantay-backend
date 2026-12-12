<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Command;

use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use App\Shared\Command\BaseCommand;

final readonly class UpdateProfileCommand extends BaseCommand
{
    public function __construct(
        public User|Mentor $account,
        public string $fullName,
        public ?int $churchId,
        public ?string $churchOther,
        public string $birthDate,
    ) {}
}
