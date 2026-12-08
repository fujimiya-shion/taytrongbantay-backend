<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\UseCase;

use App\Module\Identity\Application\Command\ResendVerificationEmailCommand;
use App\Module\Identity\Domain\Exception\TooManyVerificationEmailRequestsException;
use App\Module\Identity\Domain\Port\Out\Notification\EmailVerificationNotifierInterface;
use App\Module\Identity\Domain\Port\Out\Persistence\MentorRepositoryInterface;
use App\Module\Identity\Domain\Port\Out\Persistence\UserRepositoryInterface;
use App\Shared\Output\VoidOutput;
use App\Shared\UseCase\UseCase;
use Illuminate\Cache\RateLimiter;

/**
 * Gửi lại email xác thực (US-02.02 #34, task #98).
 * Luôn trả cùng một kết quả dù email có tồn tại / đã xác thực hay không, để không lộ email nào đã đăng ký.
 */
final class ResendVerificationEmailUseCase implements UseCase
{
    // Tối đa 3 lần gửi trong 15 phút theo email + IP, chống spam hộp thư.
    private const MAX_ATTEMPTS = 3;

    private const DECAY_SECONDS = 15 * 60;

    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly MentorRepositoryInterface $mentors,
        private readonly EmailVerificationNotifierInterface $notifier,
        private readonly RateLimiter $limiter,
    ) {}

    public function execute(ResendVerificationEmailCommand $command): VoidOutput
    {
        $throttleKey = 'identity:verify-email-resend:'.sha1(mb_strtolower($command->email).'|'.$command->ip);

        if ($this->limiter->tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            throw new TooManyVerificationEmailRequestsException($this->limiter->availableIn($throttleKey));
        }

        $this->limiter->hit($throttleKey, self::DECAY_SECONDS);

        $account = $this->users->findByEmail($command->email) ?? $this->mentors->findByEmail($command->email);

        if ($account !== null && $account->email_verified_at === null) {
            $this->notifier->sendVerificationLink($account);
        }

        return new VoidOutput;
    }
}
