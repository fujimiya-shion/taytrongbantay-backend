<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Exception;

use App\Core\Exception\BusinessException;
use App\Module\Identity\Domain\Enum\AccountStatus;

/**
 * Chỉ duyệt / từ chối được tài khoản đang chờ duyệt (#100).
 */
final class RegistrationNotPendingException extends BusinessException
{
    public function __construct(AccountStatus $status)
    {
        parent::__construct(
            message: 'Only pending registrations can be approved or rejected',
            errors: ['status' => ["The account is already {$status->value}."]],
        );
    }
}
