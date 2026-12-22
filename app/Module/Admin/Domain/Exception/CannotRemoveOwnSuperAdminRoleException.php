<?php

declare(strict_types=1);

namespace App\Module\Admin\Domain\Exception;

use App\Core\Exception\BusinessException;

/** super_admin tự gỡ role super_admin của mình có thể làm mất luôn người quản trị hệ thống. */
final class CannotRemoveOwnSuperAdminRoleException extends BusinessException
{
    public function __construct()
    {
        $message = __('You cannot remove the super admin role from your own account');

        parent::__construct($message, errors: ['roles' => [$message]]);
    }
}
