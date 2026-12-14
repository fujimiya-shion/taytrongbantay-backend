<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Exception;

use App\Core\Exception\BusinessException;
use App\Module\Identity\Domain\Enum\AccountStatus;

/**
 * Tài khoản chưa được duyệt / bị từ chối / bị khoá: không cấp token.
 */
final class AccountNotActiveException extends BusinessException
{
    public function __construct(public readonly AccountStatus $accountStatus)
    {
        parent::__construct(match ($accountStatus) {
            AccountStatus::Pending => 'Your account is waiting for approval',
            AccountStatus::Rejected => 'Your registration was rejected',
            AccountStatus::Locked => 'Your account is locked',
            AccountStatus::Active => 'Your account is active',
        }, errors: ['status' => [$accountStatus->value]]);
    }

    public function status(): int
    {
        return 403;
    }
}
