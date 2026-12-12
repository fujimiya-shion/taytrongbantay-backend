<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Output;

use App\Module\Identity\Domain\Model\User;

final readonly class LoginUserOutput extends LoginAccountOutput
{
    public function __construct(
        public User $user,
        string $token,
    ) {
        parent::__construct($token);
    }
}
