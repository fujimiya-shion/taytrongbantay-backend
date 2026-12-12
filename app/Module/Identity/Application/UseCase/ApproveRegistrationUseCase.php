<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\UseCase;

use App\Module\Identity\Application\Command\ApproveRegistrationCommand;
use App\Module\Identity\Application\Output\ApproveRegistrationOutput;
use App\Module\Identity\Application\Strategy\AccountReviewStrategyInterface;
use App\Module\Identity\Domain\Enum\AccountStatus;
use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Exception\AccountEmailConflictException;
use App\Module\Identity\Domain\Exception\UnsupportedAccountTypeException;
use App\Module\Identity\Domain\Port\Out\Notification\RegistrationResultNotifierInterface;
use App\Shared\UseCase\UseCase;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Admin duyệt đăng ký (US-02.03 #35, task #100): Pending → Active, giữ hoặc đổi loại tài khoản.
 *
 * Đổi loại (Thiếu niên ↔ ACHD) thì chuyển bản ghi sang bảng kia (users ↔ mentors) trong một transaction:
 * id mới, giữ email, hồ sơ, mật khẩu, trạng thái xác thực email và ngày đăng ký.
 * Giả định: tài khoản Pending chưa có dữ liệu tham chiếu theo id (chưa đăng nhập được nên chưa có token #102,
 * chưa có lượt chơi #58), nên đổi id an toàn.
 */
final class ApproveRegistrationUseCase implements UseCase
{
    /**
     * @param  iterable<AccountReviewStrategyInterface>  $strategies
     */
    public function __construct(
        private readonly iterable $strategies,
        private readonly RegistrationResultNotifierInterface $notifier,
    ) {}

    public function execute(ApproveRegistrationCommand $command): ApproveRegistrationOutput
    {
        $targetType = $command->approveAs ?? $command->accountType;
        $source = $this->strategyFor($command->accountType);
        $target = $this->strategyFor($targetType);

        $review = [
            'status' => AccountStatus::Active,
            'reviewed_at' => Carbon::now(),
            'reviewed_by' => $command->reviewedBy,
            'rejection_reason' => null,
        ];

        $account = DB::transaction(function () use ($command, $targetType, $source, $target, $review): Authenticatable {
            // Khoá dòng: Admin thứ hai duyệt cùng lúc phải chờ, rồi thấy tài khoản không còn Pending / đã chuyển bảng.
            $account = $source->findPending($command->accountId);

            if ($targetType === $command->accountType) {
                return $source->markReviewed($account, $review);
            }

            // Email chỉ unique trong từng loại tài khoản (#194): bảng đích có thể đã có email này.
            if ($target->emailExists((string) $account->email)) {
                throw new AccountEmailConflictException($targetType);
            }

            $source->remove($account);

            try {
                return $target->createFrom($account, $review);
            } catch (UniqueConstraintViolationException) {
                // Có người vừa tạo tài khoản cùng email ở bảng đích sau bước kiểm tra trên.
                throw new AccountEmailConflictException($targetType);
            }
        });

        // Gửi mail và phát event sau khi commit: không báo "đã duyệt" cho thay đổi bị rollback.
        $this->notifier->sendApproved($targetType, $account);
        event($target->approvedEvent($account));

        return new ApproveRegistrationOutput($account);
    }

    private function strategyFor(AccountType $accountType): AccountReviewStrategyInterface
    {
        foreach ($this->strategies as $strategy) {
            if ($strategy->supports($accountType)) {
                return $strategy;
            }
        }

        throw new UnsupportedAccountTypeException($accountType->value);
    }
}
