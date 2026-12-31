<?php

declare(strict_types=1);

namespace App\Module\Catalog\Inbound\Rest\V1\Controller;

use App\Core\Http\Controller\ApiController;
use App\Module\Catalog\Application\Command\GetChurchDetailCommand;
use App\Module\Catalog\Application\Command\GetChurchListCommand;
use App\Module\Catalog\Application\UseCase\GetChurchDetailUseCase;
use App\Module\Catalog\Application\UseCase\GetChurchListUseCase;
use App\Module\Catalog\Domain\Model\Church;
use App\Module\Catalog\Inbound\Rest\V1\Dto\ChurchQueryParams;
use App\Module\Catalog\Inbound\Rest\V1\Dto\ChurchResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChurchController extends ApiController
{
    public function index(Request $request, GetChurchListUseCase $useCase): JsonResponse
    {
        $criteria = ChurchQueryParams::fromRequest($request)->toCriteria(allowedSorts: ['name']);

        $output = $useCase->execute(new GetChurchListCommand($criteria));

        return $this->success(
            $output->paginator->through(fn (Church $church) => new ChurchResource($church))
        );
    }

    public function show(int $id, GetChurchDetailUseCase $useCase): JsonResponse
    {
        $output = $useCase->execute(new GetChurchDetailCommand($id));

        return $this->success(new ChurchResource($output->church));
    }
}
