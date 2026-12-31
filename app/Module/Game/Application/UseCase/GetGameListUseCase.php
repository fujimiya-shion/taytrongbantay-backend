<?php

declare(strict_types=1);

namespace App\Module\Game\Application\UseCase;

use App\Module\Game\Application\Command\GetGameListCommand;
use App\Module\Game\Application\Output\GetGameListOutput;
use App\Module\Game\Domain\Port\Out\Persistence\GameRepositoryInterface;
use App\Shared\UseCase\UseCase;

final class GetGameListUseCase implements UseCase
{
    public function __construct(private readonly GameRepositoryInterface $gameRepository) {}

    public function execute(GetGameListCommand $command): GetGameListOutput
    {
        return new GetGameListOutput($this->gameRepository->paginate($command->criteria));
    }
}
