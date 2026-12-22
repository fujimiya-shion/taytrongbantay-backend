<?php

declare(strict_types=1);

namespace App\Module\Admin\Domain\Exception;

use App\Core\Exception\BusinessException;

/**
 * Chỉ super_admin được gán / gỡ role super_admin và sửa / xoá tài khoản super_admin
 * (chặn tự nâng quyền và chiếm tài khoản super_admin).
 */
final class SuperAdminRoleRequiredException extends BusinessException
{
    public function __construct()
    {
        $message = __('Only a super admin can manage super admin accounts or the super admin role');

        parent::__construct($message, errors: ['roles' => [$message]]);
    }

    public function status(): int
    {
        return 403;
    }
}
