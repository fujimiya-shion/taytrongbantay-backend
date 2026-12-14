<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\UseCase;

use App\Module\Identity\Application\Command\LoginAccountCommand;
use App\Module\Identity\Application\Output\LoginAccountOutput;
use App\Module\Identity\Application\Strategy\AccountAuthenticationStrategyInterface;
use App\Module\Identity\Domain\Exception\InvalidCredentialsException;
use App\Module\Identity\Domain\Exception\TooManyLoginAttemptsException;
use App\Module\Identity\Domain\Exception\UnsupportedAccountTypeException;
use App\Shared\UseCase\UseCase;
use Illuminate\Cache\RateLimiter;

/**
 * Đăng nhập web game cho Thiếu niên (users) và ACHD (mentors), cấp token Sanctum (US-02.04, #102).
 * Giới hạn số lần sai cấu hình ở identity.login (IDENTITY_LOGIN_* trong .env).
 */
final class LoginAccountUseCase implements UseCase
{
    /**
     * @param  iterable<AccountAuthenticationStrategyInterface>  $strategies
     */
    public function __construct(
        private readonly iterable $strategies,
        private readonly RateLimiter $limiter,
    ) {}

    public function execute(LoginAccountCommand $command): LoginAccountOutput
    {
        $strategy = $this->strategyFor($command);

        $throttleKey = 'identity:login:'.sha1(
            mb_strtolower($command->email).'|'.$command->accountType->value.'|'.$command->ip
        );

        if ($this->limiter->tooManyAttempts($throttleKey, (int) config('identity.login.max_attempts'))) {
            throw new TooManyLoginAttemptsException($this->limiter->availableIn($throttleKey));
        }

        try {
            $output = $strategy->login($command);
        } catch (InvalidCredentialsException $exception) {
            $this->limiter->hit($throttleKey, (int) config('identity.login.decay_seconds'));

            throw $exception;
        }

        $this->limiter->clear($throttleKey);

        return $output;
    }

    private function strategyFor(LoginAccountCommand $command): AccountAuthenticationStrategyInterface
    {
        foreach ($this->strategies as $strategy) {
            if ($strategy->supports($command->accountType)) {
                return $strategy;
            }
        }

        throw new UnsupportedAccountTypeException($command->accountType->value);
    }
}
