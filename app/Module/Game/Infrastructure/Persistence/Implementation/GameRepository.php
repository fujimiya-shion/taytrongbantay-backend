<?php

declare(strict_types=1);

namespace App\Module\Game\Infrastructure\Persistence\Implementation;

use App\Core\Repository\BasePersistenceRepository;
use App\Core\Support\Criteria\QueryCriteria;
use App\Module\Game\Domain\Enum\GameCode;
use App\Module\Game\Domain\Model\Game;
use App\Module\Game\Domain\Port\Out\Persistence\GameRepositoryInterface;

final class GameRepository extends BasePersistenceRepository implements GameRepositoryInterface
{
    public function __construct(Game $model)
    {
        parent::__construct($model);
    }

    public function findByCode(GameCode $code): ?Game
    {
        $game = $this->first(QueryCriteria::make()->where('code', $code->value));

        return $game instanceof Game ? $game : null;
    }
}
