<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\UseCase;

use App\Module\Identity\Application\Command\ResetPasswordCommand;
use App\Module\Identity\Domain\Exception\InvalidPasswordResetTokenException;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use App\Module\Identity\Domain\Port\Out\Persistence\MentorRepositoryInterface;
use App\Module\Identity\Domain\Port\Out\Persistence\UserRepositoryInterface;
use App\Shared\Output\VoidOutput;
use App\Shared\Security\PasswordHasher;
use App\Shared\UseCase\UseCase;
use Illuminate\Contracts\Auth\PasswordBroker;
use Illuminate\Contracts\Auth\PasswordBrokerFactory;

/**
 * Đặt mật khẩu mới bằng token trong email (US-02.05 #37, task #104).
 * Token sai, hết hạn (60 phút) hay email không tồn tại đều trả cùng một lỗi.
 */
final class ResetPasswordUseCase implements UseCase
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly MentorRepositoryInterface $mentors,
        private readonly PasswordBrokerFactory $brokers,
    ) {}

    public function execute(ResetPasswordCommand $command): VoidOutput
    {
        $broker = $this->brokers->broker(
            $this->mentors->findByEmail($command->email) !== null ? 'mentors' : 'users',
        );

        $status = $broker->reset(
            ['email' => $command->email, 'token' => $command->token, 'password' => $command->password],
            function (User|Mentor $account, string $password): void {
                $repository = $account instanceof Mentor ? $this->mentors : $this->users;
                $repository->update($account->getKey(), ['password' => PasswordHasher::hash($password)]);

                // Đăng xuất mọi thiết bị: thu hồi toàn bộ token Sanctum cũ.
                // `tokens()` có khi model dùng HasApiTokens (#88 / #102 thêm trait này).
                if (method_exists($account, 'tokens')) {
                    $account->tokens()->delete();
                }
            },
        );

        if ($status !== PasswordBroker::PASSWORD_RESET) {
            throw new InvalidPasswordResetTokenException;
        }

        return new VoidOutput;
    }
}
