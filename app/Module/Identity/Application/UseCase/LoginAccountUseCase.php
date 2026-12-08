<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\UseCase;

use App\Module\Identity\Application\Command\LoginAccountCommand;
use App\Module\Identity\Application\Output\LoginAccountOutput;
use App\Module\Identity\Domain\Enum\AccountStatus;
use App\Module\Identity\Domain\Exception\AccountNotActiveException;
use App\Module\Identity\Domain\Exception\InvalidCredentialsException;
use App\Module\Identity\Domain\Exception\TooManyLoginAttemptsException;
use App\Module\Identity\Domain\Port\Out\Persistence\MentorRepositoryInterface;
use App\Module\Identity\Domain\Port\Out\Persistence\UserRepositoryInterface;
use App\Shared\Security\PasswordHasher;
use App\Shared\UseCase\UseCase;
use Illuminate\Cache\RateLimiter;

/**
 * Đăng nhập web game cho Thiếu niên (users) và ACHD (mentors), cấp token Sanctum (US-02.04, #102).
 */
final class LoginAccountUseCase implements UseCase
{
    // Sai 5 lần trong 15 phút (theo email + IP) thì lần thứ 6 bị chặn.
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 15 * 60;

    public const TOKEN_NAME = 'game';

    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly MentorRepositoryInterface $mentors,
        private readonly RateLimiter $limiter,
    ) {}

    public function execute(LoginAccountCommand $command): LoginAccountOutput
    {
        $throttleKey = 'identity:login:'.sha1(mb_strtolower($command->email).'|'.$command->ip);

        if ($this->limiter->tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            throw new TooManyLoginAttemptsException($this->limiter->availableIn($throttleKey));
        }

        // Email là duy nhất trên cả users và mentors (rule đăng ký), nên chỉ khớp tối đa 1 tài khoản.
        $account = $this->users->findByEmail($command->email) ?? $this->mentors->findByEmail($command->email);

        if ($account === null || ! PasswordHasher::matches($command->password, $account->getAuthPassword())) {
            $this->limiter->hit($throttleKey, self::DECAY_SECONDS);

            throw new InvalidCredentialsException;
        }

        // Mật khẩu đúng nhưng chưa được duyệt / bị từ chối / bị khoá: báo rõ trạng thái, không cấp token.
        if ($account->status !== AccountStatus::Active) {
            throw new AccountNotActiveException($account->status);
        }

        $this->limiter->clear($throttleKey);

        return new LoginAccountOutput($account, $account->createToken(self::TOKEN_NAME)->plainTextToken);
    }
}
