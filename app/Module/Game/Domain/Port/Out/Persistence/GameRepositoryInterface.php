<?php

declare(strict_types=1);

namespace App\Module\Game\Domain\Port\Out\Persistence;

use App\Core\Repository\ReadRepositoryInterface;
use App\Core\Repository\WriteRepositoryInterface;
use App\Module\Game\Domain\Enum\GameCode;
use App\Module\Game\Domain\Model\Game;

interface GameRepositoryInterface extends ReadRepositoryInterface, WriteRepositoryInterface
{
    public function findByCode(GameCode $code): ?Game;
}
