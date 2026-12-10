<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\UseCase;

use App\Module\Identity\Application\Command\ForgotPasswordCommand;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use App\Module\Identity\Domain\Port\Out\Notification\PasswordResetNotifierInterface;
use App\Module\Identity\Domain\Port\Out\Persistence\MentorRepositoryInterface;
use App\Shared\Output\VoidOutput;
use App\Shared\UseCase\UseCase;
use Illuminate\Contracts\Auth\PasswordBrokerFactory;

/**
 * Yêu cầu đặt lại mật khẩu (US-02.05 #37, task #104).
 * Luôn trả cùng một kết quả dù email có tồn tại hay bị throttle, để không lộ email nào đã đăng ký.
 */
final class ForgotPasswordUseCase implements UseCase
{
    public function __construct(
        private readonly MentorRepositoryInterface $mentors,
        private readonly PasswordBrokerFactory $brokers,
        private readonly PasswordResetNotifierInterface $notifier,
    ) {}

    public function execute(ForgotPasswordCommand $command): VoidOutput
    {
        // Email là duy nhất giữa users và mentors. Mọi email (kể cả email không tồn tại) đều đi qua đúng
        // một broker, nên thời gian xử lý không phân biệt được email nào đã đăng ký.
        $broker = $this->brokers->broker(
            $this->mentors->findByEmail($command->email) !== null ? 'mentors' : 'users',
        );

        // Kết quả của broker (đã gửi, email không tồn tại, bị throttle 60 giây) đều được bỏ qua.
        $broker->sendResetLink(['email' => $command->email], function (User|Mentor $account, string $token): void {
            $this->notifier->sendResetLink($account, $token);
        });

        return new VoidOutput;
    }
}
