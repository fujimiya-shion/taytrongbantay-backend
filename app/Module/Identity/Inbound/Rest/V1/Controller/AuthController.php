<?php

declare(strict_types=1);

namespace App\Module\Identity\Inbound\Rest\V1\Controller;

use App\Core\Http\Controller\ApiController;
use App\Module\Identity\Application\Command\LogoutAccountCommand;
use App\Module\Identity\Application\Output\RegisterMentorOutput;
use App\Module\Identity\Application\Output\RegisterUserOutput;
use App\Module\Identity\Application\UseCase\LoginAccountUseCase;
use App\Module\Identity\Application\UseCase\LogoutAccountUseCase;
use App\Module\Identity\Application\UseCase\RegisterAccountUseCase;
use App\Module\Identity\Inbound\Rest\V1\Dto\AuthTokenResource;
use App\Module\Identity\Inbound\Rest\V1\Dto\LoginAccountRequest;
use App\Module\Identity\Inbound\Rest\V1\Dto\MentorResource;
use App\Module\Identity\Inbound\Rest\V1\Dto\RegisterAccountRequest;
use App\Module\Identity\Inbound\Rest\V1\Dto\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends ApiController
{
    public function register(RegisterAccountRequest $request, RegisterAccountUseCase $useCase): JsonResponse
    {
        $output = $useCase->execute($request->toCommand());

        $resource = match (true) {
            $output instanceof RegisterUserOutput => new UserResource($output->user),
            $output instanceof RegisterMentorOutput => new MentorResource($output->mentor),
        };

        return $this->success($resource, 201, 'Waiting for approval');
    }

    public function login(LoginAccountRequest $request, LoginAccountUseCase $useCase): JsonResponse
    {
        $output = $useCase->execute($request->toCommand());

        return $this->success(new AuthTokenResource($output));
    }

    public function logout(Request $request, LogoutAccountUseCase $useCase): JsonResponse
    {
        // Route nằm sau auth:sanctum nên user() luôn là User hoặc Mentor.
        $useCase->execute(new LogoutAccountCommand($request->user()));

        return $this->success(null);
    }
}
