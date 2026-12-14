<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\UseCase;

use App\Module\Identity\Application\Command\GetProfileCommand;
use App\Module\Identity\Application\Output\ProfileOutput;
use App\Module\Identity\Application\Strategy\AccountProfileStrategyInterface;
use App\Module\Identity\Domain\Exception\UnsupportedAccountTypeException;
use App\Shared\UseCase\UseCase;

final class GetProfileUseCase implements UseCase
{
    /**
     * @param  iterable<AccountProfileStrategyInterface>  $strategies
     */
    public function __construct(
        private readonly iterable $strategies,
    ) {}

    public function execute(GetProfileCommand $command): ProfileOutput
    {
        foreach ($this->strategies as $strategy) {
            if ($strategy->supports($command->account)) {
                return $strategy->getProfile($command->account);
            }
        }

        throw new UnsupportedAccountTypeException($command->account::class);
    }
}
