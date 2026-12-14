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
        $statusLabel = __('identity::registration_review.account_statuses.'.$status->value);

        parent::__construct(
            message: __('identity::registration_review.errors.not_pending'),
            errors: ['status' => [__('identity::registration_review.errors.not_pending_status', ['status' => $statusLabel])]],
        );
    }
}
