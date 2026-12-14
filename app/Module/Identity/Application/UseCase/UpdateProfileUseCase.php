<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\UseCase;

use App\Module\Identity\Application\Command\UpdateProfileCommand;
use App\Module\Identity\Application\Output\ProfileOutput;
use App\Module\Identity\Application\Strategy\AccountProfileStrategyInterface;
use App\Module\Identity\Domain\Exception\UnsupportedAccountTypeException;
use App\Shared\UseCase\UseCase;

final class UpdateProfileUseCase implements UseCase
{
    /**
     * @param  iterable<AccountProfileStrategyInterface>  $strategies
     */
    public function __construct(
        private readonly iterable $strategies,
    ) {}

    public function execute(UpdateProfileCommand $command): ProfileOutput
    {
        foreach ($this->strategies as $strategy) {
            if ($strategy->supports($command->account)) {
                return $strategy->updateProfile($command);
            }
        }

        throw new UnsupportedAccountTypeException($command->account::class);
    }
}
