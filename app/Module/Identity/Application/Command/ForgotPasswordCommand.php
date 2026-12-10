<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Command;

use App\Shared\Command\BaseCommand;

final readonly class ForgotPasswordCommand extends BaseCommand
{
    public function __construct(
        public string $email,
    ) {}
}
