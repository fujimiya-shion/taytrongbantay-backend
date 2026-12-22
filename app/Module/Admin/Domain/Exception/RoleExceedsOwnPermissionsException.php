<?php

declare(strict_types=1);

namespace App\Module\Admin\Domain\Exception;

use App\Core\Exception\BusinessException;

/**
 * Admin không phải super_admin chỉ được gán role mà mọi permission của role đó mình đều có:
 * chặn tự nâng quyền (gán role mạnh hơn cho chính mình) và nâng quyền gián tiếp (tạo tài khoản mới mang role mạnh hơn).
 */
final class RoleExceedsOwnPermissionsException extends BusinessException
{
    /**
     * @param  list<string>  $roles  Role vượt quyền của người thao tác
     */
    public function __construct(array $roles)
    {
        $message = __('You cannot grant roles with permissions you do not have: :roles', ['roles' => implode(', ', $roles)]);

        parent::__construct($message, errors: ['roles' => [$message]]);
    }

    public function status(): int
    {
        return 403;
    }
}
