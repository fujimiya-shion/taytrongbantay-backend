<?php

declare(strict_types=1);

namespace App\Module\Admin\Domain\Exception;

use App\Core\Exception\BusinessException;

/** Email đã được một tài khoản quản trị khác (chưa xoá) sử dụng. */
final class AdminEmailConflictException extends BusinessException
{
    public function __construct()
    {
        $message = __('This email is already used by another administrator');

        parent::__construct($message, errors: ['email' => [$message]]);
    }

    public function status(): int
    {
        return 409;
    }
}
