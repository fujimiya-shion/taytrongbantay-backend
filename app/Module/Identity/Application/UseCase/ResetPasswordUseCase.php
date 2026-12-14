<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\UseCase;

use App\Module\Identity\Application\Command\ResetPasswordCommand;
use App\Module\Identity\Application\Strategy\PasswordResetStrategyInterface;
use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Exception\InvalidPasswordResetTokenException;
use App\Module\Identity\Domain\Exception\UnsupportedAccountTypeException;
use App\Shared\Output\VoidOutput;
use App\Shared\Security\PasswordHasher;
use App\Shared\UseCase\UseCase;
use Illuminate\Contracts\Auth\PasswordBroker;
use Illuminate\Contracts\Auth\PasswordBrokerFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Đặt mật khẩu mới bằng token trong email (US-02.05 #37, task #104).
 * Token sai, hết hạn hay email không tồn tại đều trả cùng một lỗi.
 */
final class ResetPasswordUseCase implements UseCase
{
    /**
     * @param  iterable<PasswordResetStrategyInterface>  $strategies
     */
    public function __construct(
        private readonly iterable $strategies,
        private readonly PasswordBrokerFactory $brokerFactory,
    ) {}

    public function execute(ResetPasswordCommand $command): VoidOutput
    {
        $strategy = $this->resolveStrategy($command->accountType);
        $broker = $this->brokerFactory->broker($strategy->brokerName());

        $status = $broker->reset(
            ['email' => $command->email, 'token' => $command->token, 'password' => $command->password],
            function (Authenticatable $account, string $password) use ($strategy): void {
                $strategy->updatePassword($account, PasswordHasher::hash($password));
                $strategy->revokeTokens($account);
            },
        );

        if ($status !== PasswordBroker::PASSWORD_RESET) {
            throw new InvalidPasswordResetTokenException;
        }

        return new VoidOutput;
    }

    private function resolveStrategy(AccountType $accountType): PasswordResetStrategyInterface
    {
        foreach ($this->strategies as $strategy) {
            if ($strategy->supports($accountType)) {
                return $strategy;
            }
        }

        throw new UnsupportedAccountTypeException($accountType->value);
    }
}
