<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\UseCase;

use App\Module\Identity\Application\Command\LogoutAccountCommand;
use App\Module\Identity\Application\Strategy\AccountAuthenticationStrategyInterface;
use App\Module\Identity\Domain\Exception\UnsupportedAccountTypeException;
use App\Shared\Output\VoidOutput;
use App\Shared\UseCase\UseCase;

/**
 * Đăng xuất web game: thu hồi token Sanctum đang dùng (US-02.04, #102).
 * Các token khác của cùng tài khoản (thiết bị khác) vẫn còn hiệu lực.
 */
final class LogoutAccountUseCase implements UseCase
{
    /**
     * @param  iterable<AccountAuthenticationStrategyInterface>  $strategies
     */
    public function __construct(
        private readonly iterable $strategies,
    ) {}

    public function execute(LogoutAccountCommand $command): VoidOutput
    {
        foreach ($this->strategies as $strategy) {
            if ($strategy->supports($command->accountType)) {
                $strategy->logout($command);

                return new VoidOutput;
            }
        }

        throw new UnsupportedAccountTypeException($command->accountType->value);
    }
}
