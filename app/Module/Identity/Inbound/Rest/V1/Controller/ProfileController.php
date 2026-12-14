<?php

declare(strict_types=1);

namespace App\Module\Identity\Inbound\Rest\V1\Controller;

use App\Core\Http\Controller\ApiController;
use App\Module\Identity\Application\Command\GetProfileCommand;
use App\Module\Identity\Application\Output\MentorProfileOutput;
use App\Module\Identity\Application\Output\UserProfileOutput;
use App\Module\Identity\Application\UseCase\GetProfileUseCase;
use App\Module\Identity\Application\UseCase\UpdateProfileUseCase;
use App\Module\Identity\Inbound\Rest\V1\Dto\MentorResource;
use App\Module\Identity\Inbound\Rest\V1\Dto\UpdateProfileRequest;
use App\Module\Identity\Inbound\Rest\V1\Dto\UserResource;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends ApiController
{
    public function show(Request $request, GetProfileUseCase $useCase): JsonResponse
    {
        /** @var Authenticatable $account */
        $account = $request->user();
        $output = $useCase->execute(new GetProfileCommand($account));

        $resource = match (true) {
            $output instanceof UserProfileOutput => new UserResource($output->user),
            $output instanceof MentorProfileOutput => new MentorResource($output->mentor),
        };

        return $this->success($resource);
    }

    public function update(UpdateProfileRequest $request, UpdateProfileUseCase $useCase): JsonResponse
    {
        $output = $useCase->execute($request->toCommand());

        $resource = match (true) {
            $output instanceof UserProfileOutput => new UserResource($output->user),
            $output instanceof MentorProfileOutput => new MentorResource($output->mentor),
        };

        return $this->success($resource, 200, __('Profile updated'));
    }
}
