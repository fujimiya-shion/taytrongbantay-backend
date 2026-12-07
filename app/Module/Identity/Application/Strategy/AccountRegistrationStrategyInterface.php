<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Strategy;

use App\Module\Identity\Application\Command\RegisterAccountCommand;
use App\Module\Identity\Application\Output\RegisterAccountOutput;
use App\Module\Identity\Domain\Enum\AccountType;

interface AccountRegistrationStrategyInterface
{
    public function supports(AccountType $accountType): bool;

    public function register(RegisterAccountCommand $command): RegisterAccountOutput;
}
