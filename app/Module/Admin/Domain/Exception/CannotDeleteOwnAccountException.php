<?php

declare(strict_types=1);

namespace App\Module\Admin\Domain\Exception;

use App\Core\Exception\BusinessException;

/** Không tự xoá tài khoản quản trị đang đăng nhập. */
final class CannotDeleteOwnAccountException extends BusinessException
{
    public function __construct()
    {
        parent::__construct(__('You cannot delete your own account'));
    }
}
