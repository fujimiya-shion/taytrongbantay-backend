<?php

declare(strict_types=1);

namespace App\Module\Identity\Inbound\Rest\V1\Controller;

use App\Core\Http\Controller\ApiController;
use App\Module\Identity\Application\UseCase\RegisterAccountUseCase;
use App\Module\Identity\Inbound\Rest\V1\Dto\RegisterAccountRequest;
use App\Module\Identity\Inbound\Rest\V1\Dto\RegisteredAccountResource;
use Illuminate\Http\JsonResponse;

class AuthController extends ApiController
{
    public function register(RegisterAccountRequest $request, RegisterAccountUseCase $useCase): JsonResponse
    {
        $output = $useCase->execute($request->toCommand());

        return $this->success(
            new RegisteredAccountResource($output->account, $output->accountType),
            201,
            'Waiting for approval',
        );
    }
}
