<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\UseCase;

use App\Module\Identity\Application\Command\VerifyEmailCommand;
use App\Module\Identity\Application\Output\VerifyEmailOutput;
use App\Module\Identity\Application\Strategy\EmailVerificationStrategyInterface;
use App\Module\Identity\Domain\Exception\UnsupportedAccountTypeException;
use App\Shared\UseCase\UseCase;

/**
 * Xác thực email qua link đã ký (US-02.02 #34, task #98).
 * Chữ ký của link do VerifyEmailRequest kiểm tra; strategy theo loại tài khoản kiểm tra tài khoản, hash email và hạn link.
 */
final class VerifyEmailUseCase implements UseCase
{
    /**
     * @param  iterable<EmailVerificationStrategyInterface>  $strategies
     */
    public function __construct(
        private readonly iterable $strategies,
    ) {}

    public function execute(VerifyEmailCommand $command): VerifyEmailOutput
    {
        foreach ($this->strategies as $strategy) {
            if ($strategy->supports($command->accountType)) {
                return $strategy->verify($command);
            }
        }

        throw new UnsupportedAccountTypeException($command->accountType->value);
    }
}
