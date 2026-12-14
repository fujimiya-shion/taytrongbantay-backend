<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\UseCase;

use App\Module\Identity\Application\Command\ForgotPasswordCommand;
use App\Module\Identity\Application\Strategy\PasswordResetStrategyInterface;
use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Exception\UnsupportedAccountTypeException;
use App\Module\Identity\Domain\Port\Out\Notification\PasswordResetNotifierInterface;
use App\Shared\Output\VoidOutput;
use App\Shared\UseCase\UseCase;
use Illuminate\Contracts\Auth\PasswordBrokerFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Yêu cầu đặt lại mật khẩu (US-02.05 #37, task #104).
 * Luôn trả cùng một kết quả dù email có tồn tại hay bị throttle, để không lộ email nào đã đăng ký.
 */
final class ForgotPasswordUseCase implements UseCase
{
    /**
     * @param  iterable<PasswordResetStrategyInterface>  $strategies
     */
    public function __construct(
        private readonly iterable $strategies,
        private readonly PasswordBrokerFactory $brokerFactory,
        private readonly PasswordResetNotifierInterface $notifier,
    ) {}

    public function execute(ForgotPasswordCommand $command): VoidOutput
    {
        $strategy = $this->resolveStrategy($command->accountType);
        $brokerName = $strategy->brokerName();
        $broker = $this->brokerFactory->broker($brokerName);

        // Kết quả của broker (đã gửi, email không tồn tại, bị throttle) đều được bỏ qua.
        $broker->sendResetLink(['email' => $command->email], function (Authenticatable $account, string $token) use ($command, $brokerName): void {
            $this->notifier->sendResetLink($account, $token, $command->accountType, $brokerName);
        });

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
