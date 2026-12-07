<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Output;

use App\Module\Identity\Domain\Model\User;

final readonly class RegisterUserOutput extends RegisterAccountOutput
{
    public function __construct(
        public User $user,
    ) {}
}
