<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\UseCase;

use App\Module\Identity\Application\Command\RegisterAccountCommand;
use App\Module\Identity\Application\Output\RegisterAccountOutput;
use App\Module\Identity\Application\Strategy\AccountRegistrationStrategyInterface;
use App\Module\Identity\Domain\Exception\UnsupportedAccountTypeException;
use App\Shared\UseCase\UseCase;

final class RegisterAccountUseCase implements UseCase
{
    /**
     * @param  iterable<AccountRegistrationStrategyInterface>  $strategies
     */
    public function __construct(
        private readonly iterable $strategies,
    ) {}

    public function execute(RegisterAccountCommand $command): RegisterAccountOutput
    {
        foreach ($this->strategies as $strategy) {
            if ($strategy->supports($command->accountType)) {
                return $strategy->register($command);
            }
        }

        throw new UnsupportedAccountTypeException($command->accountType->value);
    }
}
