<?php

declare(strict_types=1);

namespace App\Module\Game\Inbound\Rest\V1\Controller;

use App\Core\Http\Controller\ApiController;
use App\Module\Game\Application\Command\GetGameListCommand;
use App\Module\Game\Application\UseCase\GetGameListUseCase;
use App\Module\Game\Domain\Model\Game;
use App\Module\Game\Inbound\Rest\V1\Dto\GameQueryParams;
use App\Module\Game\Inbound\Rest\V1\Dto\GameResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GameController extends ApiController
{
    public function index(Request $request, GetGameListUseCase $useCase): JsonResponse
    {
        $criteria = GameQueryParams::fromRequest($request)->toCriteria(allowedSorts: ['id', 'name']);

        $output = $useCase->execute(new GetGameListCommand($criteria));

        return $this->success(
            $output->paginator->through(fn (Game $game) => new GameResource($game))
        );
    }
}
