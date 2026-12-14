<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\UseCase;

use App\Module\Identity\Application\Command\ResendVerificationEmailCommand;
use App\Module\Identity\Application\Strategy\EmailVerificationStrategyInterface;
use App\Module\Identity\Domain\Exception\TooManyVerificationEmailRequestsException;
use App\Module\Identity\Domain\Exception\UnsupportedAccountTypeException;
use App\Shared\Output\VoidOutput;
use App\Shared\UseCase\UseCase;
use Illuminate\Cache\RateLimiter;

/**
 * Gửi lại email xác thực (US-02.02 #34, task #98).
 * Luôn trả cùng một kết quả dù email có tồn tại / đã xác thực hay không, để không lộ email nào đã đăng ký.
 * Giới hạn số lần gửi cấu hình ở identity.email_verification.resend (EMAIL_VERIFICATION_RESEND_* trong .env).
 */
final class ResendVerificationEmailUseCase implements UseCase
{
    /**
     * @param  iterable<EmailVerificationStrategyInterface>  $strategies
     */
    public function __construct(
        private readonly iterable $strategies,
        private readonly RateLimiter $limiter,
    ) {}

    public function execute(ResendVerificationEmailCommand $command): VoidOutput
    {
        $strategy = $this->strategyFor($command);

        $throttleKey = 'identity:verify-email-resend:'.sha1(
            mb_strtolower($command->email).'|'.$command->accountType->value.'|'.$command->ip
        );

        if ($this->limiter->tooManyAttempts($throttleKey, (int) config('identity.email_verification.resend.max_attempts'))) {
            throw new TooManyVerificationEmailRequestsException($this->limiter->availableIn($throttleKey));
        }

        $this->limiter->hit($throttleKey, (int) config('identity.email_verification.resend.decay_seconds'));

        $strategy->resend($command);

        return new VoidOutput;
    }

    private function strategyFor(ResendVerificationEmailCommand $command): EmailVerificationStrategyInterface
    {
        foreach ($this->strategies as $strategy) {
            if ($strategy->supports($command->accountType)) {
                return $strategy;
            }
        }

        throw new UnsupportedAccountTypeException($command->accountType->value);
    }
}
