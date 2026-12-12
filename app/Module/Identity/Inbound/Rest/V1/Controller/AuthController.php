<?php

declare(strict_types=1);

namespace App\Module\Identity\Inbound\Rest\V1\Controller;

use App\Core\Http\Controller\ApiController;
use App\Module\Identity\Application\Output\RegisterMentorOutput;
use App\Module\Identity\Application\Output\RegisterUserOutput;
use App\Module\Identity\Application\UseCase\ForgotPasswordUseCase;
use App\Module\Identity\Application\UseCase\RegisterAccountUseCase;
use App\Module\Identity\Application\UseCase\ResendVerificationEmailUseCase;
use App\Module\Identity\Application\UseCase\VerifyEmailUseCase;
use App\Module\Identity\Inbound\Rest\V1\Dto\MentorResource;
use App\Module\Identity\Inbound\Rest\V1\Dto\RegisterAccountRequest;
use App\Module\Identity\Inbound\Rest\V1\Dto\ResendVerificationEmailRequest;
use App\Module\Identity\Application\UseCase\ResetPasswordUseCase;
use App\Module\Identity\Inbound\Rest\V1\Dto\ForgotPasswordRequest;
use App\Module\Identity\Inbound\Rest\V1\Dto\MentorResource;
use App\Module\Identity\Inbound\Rest\V1\Dto\RegisterAccountRequest;
use App\Module\Identity\Inbound\Rest\V1\Dto\ResetPasswordRequest;
use App\Module\Identity\Inbound\Rest\V1\Dto\UserResource;
use App\Module\Identity\Inbound\Rest\V1\Dto\VerifyEmailRequest;
use Illuminate\Http\JsonResponse;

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

    public function verifyEmail(VerifyEmailRequest $request, VerifyEmailUseCase $useCase): JsonResponse
    {
        $output = $useCase->execute($request->toCommand());

        return $this->success([
            'email' => $output->account->email,
            'email_verified_at' => $output->account->email_verified_at?->toIso8601String(),
            'already_verified' => $output->alreadyVerified,
        ], 200, $output->alreadyVerified ? 'Email already verified' : 'Email verified');
    }

    public function resendVerificationEmail(ResendVerificationEmailRequest $request, ResendVerificationEmailUseCase $useCase): JsonResponse
    {
        $useCase->execute($request->toCommand());

        // Cùng một thông báo cho mọi trường hợp để không lộ email nào đã đăng ký.
        return $this->success(null, 200, 'If the email is registered and not yet verified, a new verification link has been sent');
    }
  
    public function forgotPassword(ForgotPasswordRequest $request, ForgotPasswordUseCase $useCase): JsonResponse
    {
        $useCase->execute($request->toCommand());

        // Cùng một thông báo cho mọi trường hợp để không lộ email nào đã đăng ký.
        return $this->success(null, 200, __('If the email is registered, a password reset link has been sent'));
    }

    public function resetPassword(ResetPasswordRequest $request, ResetPasswordUseCase $useCase): JsonResponse
    {
        $useCase->execute($request->toCommand());

        return $this->success(null, 200, __('Password has been reset'));
    }
}
