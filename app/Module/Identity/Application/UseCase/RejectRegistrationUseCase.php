<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\UseCase;

use App\Module\Identity\Application\Command\RejectRegistrationCommand;
use App\Module\Identity\Application\Output\RejectRegistrationOutput;
use App\Module\Identity\Application\Strategy\AccountReviewStrategyInterface;
use App\Module\Identity\Domain\Enum\AccountStatus;
use App\Module\Identity\Domain\Exception\RejectionReasonRequiredException;
use App\Module\Identity\Domain\Exception\UnsupportedAccountTypeException;
use App\Module\Identity\Domain\Port\Out\Notification\RegistrationResultNotifierInterface;
use App\Shared\UseCase\UseCase;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Admin từ chối đăng ký (US-02.03 #35, task #100): Pending → Rejected, bắt buộc có lý do,
 * gửi email kèm lý do cho người đăng ký.
 */
final class RejectRegistrationUseCase implements UseCase
{
    /**
     * @param  iterable<AccountReviewStrategyInterface>  $strategies
     */
    public function __construct(
        private readonly iterable $strategies,
        private readonly RegistrationResultNotifierInterface $notifier,
    ) {}

    public function execute(RejectRegistrationCommand $command): RejectRegistrationOutput
    {
        $reason = trim($command->reason);

        if ($reason === '') {
            throw new RejectionReasonRequiredException;
        }

        $strategy = $this->strategyFor($command);

        // Khoá dòng như khi duyệt: không thể vừa duyệt vừa từ chối cùng một tài khoản.
        $account = DB::transaction(fn (): Authenticatable => $strategy->markReviewed(
            $strategy->findPending($command->accountId),
            [
                'status' => AccountStatus::Rejected,
                'reviewed_at' => Carbon::now(),
                'reviewed_by' => $command->reviewedBy,
                'rejection_reason' => $reason,
            ],
        ));

        $this->notifier->sendRejected($account, $reason);

        return new RejectRegistrationOutput($account);
    }

    private function strategyFor(RejectRegistrationCommand $command): AccountReviewStrategyInterface
    {
        foreach ($this->strategies as $strategy) {
            if ($strategy->supports($command->accountType)) {
                return $strategy;
            }
        }

        throw new UnsupportedAccountTypeException($command->accountType->value);
    }
}
