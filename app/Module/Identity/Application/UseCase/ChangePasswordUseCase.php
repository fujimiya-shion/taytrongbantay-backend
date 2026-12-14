<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\UseCase;

use App\Module\Identity\Application\Command\ChangePasswordCommand;
use App\Module\Identity\Application\Strategy\AccountProfileStrategyInterface;
use App\Module\Identity\Domain\Exception\InvalidCurrentPasswordException;
use App\Module\Identity\Domain\Exception\UnsupportedAccountTypeException;
use App\Shared\Output\VoidOutput;
use App\Shared\Security\PasswordHasher;
use App\Shared\UseCase\UseCase;

final class ChangePasswordUseCase implements UseCase
{
    /**
     * @param  iterable<AccountProfileStrategyInterface>  $strategies
     */
    public function __construct(
        private readonly iterable $strategies,
    ) {}

    public function execute(ChangePasswordCommand $command): VoidOutput
    {
        if (! PasswordHasher::matches($command->currentPassword, (string) $command->account->getAuthPassword())) {
            throw new InvalidCurrentPasswordException;
        }

        foreach ($this->strategies as $strategy) {
            if ($strategy->supports($command->account)) {
                $strategy->changePassword($command);

                return new VoidOutput;
            }
        }

        throw new UnsupportedAccountTypeException($command->account::class);
    }
}
