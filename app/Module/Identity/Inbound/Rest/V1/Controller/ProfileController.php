<?php

declare(strict_types=1);

namespace App\Module\Identity\Inbound\Rest\V1\Controller;

use App\Core\Http\Controller\ApiController;
use App\Module\Identity\Application\Command\GetProfileCommand;
use App\Module\Identity\Application\Output\MentorProfileOutput;
use App\Module\Identity\Application\Output\UserProfileOutput;
use App\Module\Identity\Application\UseCase\ChangePasswordUseCase;
use App\Module\Identity\Application\UseCase\GetProfileUseCase;
use App\Module\Identity\Application\UseCase\UpdateProfileUseCase;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use App\Module\Identity\Inbound\Rest\V1\Dto\ChangePasswordRequest;
use App\Module\Identity\Inbound\Rest\V1\Dto\MentorResource;
use App\Module\Identity\Inbound\Rest\V1\Dto\UpdateProfileRequest;
use App\Module\Identity\Inbound\Rest\V1\Dto\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends ApiController
{
    public function show(Request $request, GetProfileUseCase $useCase): JsonResponse
    {
        /** @var User|Mentor $account */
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

        return $this->success($resource, 200, 'Profile updated');
    }

    public function changePassword(ChangePasswordRequest $request, ChangePasswordUseCase $useCase): JsonResponse
    {
        $useCase->execute($request->toCommand());

        return $this->success(null, 200, 'Password changed');
    }
}
