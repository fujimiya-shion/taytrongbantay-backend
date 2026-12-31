<?php

declare(strict_types=1);

namespace App\Module\Catalog\Inbound\Rest\V1\Controller;

use App\Core\Http\Controller\ApiController;
use App\Module\Catalog\Application\UseCase\GetProvinceListUseCase;
use App\Shared\Command\VoidCommand;
use Illuminate\Http\JsonResponse;

class ProvinceController extends ApiController
{
    public function index(GetProvinceListUseCase $useCase): JsonResponse
    {
        return $this->success($useCase->execute(new VoidCommand)->provinces);
    }
}
