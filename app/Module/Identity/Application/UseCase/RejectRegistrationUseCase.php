<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\UseCase;

use App\Module\Identity\Application\Command\RejectRegistrationCommand;
use App\Module\Identity\Application\Output\RejectRegistrationOutput;
use App\Module\Identity\Domain\Enum\AccountStatus;
use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Exception\RegistrationNotPendingException;
use App\Module\Identity\Domain\Exception\RejectionReasonRequiredException;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use App\Module\Identity\Domain\Port\Out\Notification\RegistrationResultNotifierInterface;
use App\Module\Identity\Domain\Port\Out\Persistence\MentorRepositoryInterface;
use App\Module\Identity\Domain\Port\Out\Persistence\UserRepositoryInterface;
use App\Shared\UseCase\UseCase;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Carbon;

/**
 * Admin từ chối đăng ký (US-02.03 #35, task #100): Pending → Rejected, bắt buộc có lý do,
 * gửi email kèm lý do cho người đăng ký.
 */
final class RejectRegistrationUseCase implements UseCase
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly MentorRepositoryInterface $mentors,
        private readonly RegistrationResultNotifierInterface $notifier,
    ) {}

    public function execute(RejectRegistrationCommand $command): RejectRegistrationOutput
    {
        $reason = trim($command->reason);

        if ($reason === '') {
            throw new RejectionReasonRequiredException;
        }

        $repository = $command->accountType === AccountType::Youth ? $this->users : $this->mentors;
        $account = $repository->findById($command->accountId);

        if ($account === null) {
            throw (new ModelNotFoundException)->setModel(
                $command->accountType === AccountType::Youth ? User::class : Mentor::class,
                [$command->accountId],
            );
        }

        if ($account->status !== AccountStatus::Pending) {
            throw new RegistrationNotPendingException($account->status);
        }

        /** @var User|Mentor $account */
        $account = $repository->update($account->getKey(), [
            'status' => AccountStatus::Rejected,
            'reviewed_at' => Carbon::now(),
            'rejection_reason' => $reason,
        ]);

        $this->notifier->sendRejected($account, $reason);

        return new RejectRegistrationOutput($account);
    }
}
