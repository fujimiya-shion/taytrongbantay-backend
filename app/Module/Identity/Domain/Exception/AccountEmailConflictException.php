<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Exception;

use App\Core\Exception\BusinessException;
use App\Module\Identity\Domain\Enum\AccountType;

/**
 * Đổi loại tài khoản khi duyệt (#100) mà bảng đích đã có tài khoản dùng cùng email
 * (email chỉ unique trong từng loại tài khoản, #194).
 */
final class AccountEmailConflictException extends BusinessException
{
    public function __construct(AccountType $targetType)
    {
        $type = __('identity::registration_review.account_types.'.$targetType->value);

        parent::__construct(
            message: __('identity::registration_review.errors.email_conflict', ['type' => $type]),
            errors: ['email' => [__('identity::registration_review.errors.email_conflict_field', ['type' => $type])]],
        );
    }

    public function status(): int
    {
        return 409;
    }
}
