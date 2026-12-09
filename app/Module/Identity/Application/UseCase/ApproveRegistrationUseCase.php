<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\UseCase;

use App\Module\Identity\Application\Command\ApproveRegistrationCommand;
use App\Module\Identity\Application\Output\ApproveRegistrationOutput;
use App\Module\Identity\Domain\Enum\AccountStatus;
use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Event\RegistrationApproved;
use App\Module\Identity\Domain\Exception\RegistrationNotPendingException;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use App\Module\Identity\Domain\Port\Out\Notification\RegistrationResultNotifierInterface;
use App\Module\Identity\Domain\Port\Out\Persistence\MentorRepositoryInterface;
use App\Module\Identity\Domain\Port\Out\Persistence\UserRepositoryInterface;
use App\Shared\UseCase\UseCase;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Admin duyệt đăng ký (US-02.03 #35, task #100): Pending → Active, giữ hoặc đổi loại tài khoản.
 *
 * Đổi loại (Thiếu niên ↔ ACHD) thì chuyển bản ghi sang bảng kia (users ↔ mentors) trong một transaction:
 * id mới, giữ email, hồ sơ, mật khẩu, trạng thái xác thực email và ngày đăng ký.
 */
final class ApproveRegistrationUseCase implements UseCase
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly MentorRepositoryInterface $mentors,
        private readonly RegistrationResultNotifierInterface $notifier,
    ) {}

    public function execute(ApproveRegistrationCommand $command): ApproveRegistrationOutput
    {
        $targetType = $command->approveAs ?? $command->accountType;

        $account = DB::transaction(function () use ($command, $targetType): User|Mentor {
            $account = $this->findPendingAccount($command->accountType, $command->accountId);

            $review = [
                'status' => AccountStatus::Active,
                'reviewed_at' => Carbon::now(),
                'rejection_reason' => null,
            ];

            if ($targetType === $command->accountType) {
                return $this->repository($targetType)->update($account->getKey(), $review);
            }

            return $this->transfer($account, $command->accountType, $targetType, $review);
        });

        // Gửi mail và phát event sau khi commit: không báo "đã duyệt" cho thay đổi bị rollback.
        $this->notifier->sendApproved($account);
        RegistrationApproved::dispatch($account);

        return new ApproveRegistrationOutput($account);
    }

    private function findPendingAccount(AccountType $accountType, int $id): User|Mentor
    {
        $account = $this->repository($accountType)->findById($id);

        if ($account === null) {
            throw (new ModelNotFoundException)->setModel(
                $accountType === AccountType::Youth ? User::class : Mentor::class,
                [$id],
            );
        }

        if ($account->status !== AccountStatus::Pending) {
            throw new RegistrationNotPendingException($account->status);
        }

        return $account;
    }

    /**
     * @param  array<string, mixed>  $review
     */
    private function transfer(User|Mentor $account, AccountType $fromType, AccountType $toType, array $review): User|Mentor
    {
        $attributes = [
            'full_name' => $account->full_name,
            'email' => $account->email,
            // Đã là chuỗi băm: cast 'hashed' của model không băm lại.
            'password' => $account->password,
            'church_id' => $account->church_id,
            'church_other' => $account->church_other,
            'birth_date' => $account->birth_date,
            'email_verified_at' => $account->email_verified_at,
            ...$review,
        ];

        $this->repository($fromType)->delete($account->getKey());

        return $toType === AccountType::Youth
            ? $this->users->createTransferred([...$attributes, 'name' => $account->full_name], $account->created_at)
            : $this->mentors->createTransferred($attributes, $account->created_at);
    }

    private function repository(AccountType $accountType): UserRepositoryInterface|MentorRepositoryInterface
    {
        return match ($accountType) {
            AccountType::Youth => $this->users,
            AccountType::Mentor => $this->mentors,
        };
    }
}
