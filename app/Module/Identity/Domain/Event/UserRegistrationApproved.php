<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Event;

use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Model\User;

final class UserRegistrationApproved extends RegistrationApproved
{
    public function __construct(
        public readonly User $user,
    ) {}

    public function account(): User
    {
        return $this->user;
    }

    public function accountType(): AccountType
    {
        return AccountType::Youth;
    }
}
