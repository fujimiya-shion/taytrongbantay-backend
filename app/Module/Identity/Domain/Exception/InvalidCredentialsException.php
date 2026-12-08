<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Exception;

use App\Core\Exception\BusinessException;

/**
 * Sai email hoặc mật khẩu. Không phân biệt hai trường hợp để không lộ email nào đã đăng ký.
 */
final class InvalidCredentialsException extends BusinessException
{
    public function __construct()
    {
        parent::__construct('Email or password is incorrect', errors: ['email' => ['Email or password is incorrect']]);
    }

    public function status(): int
    {
        return 401;
    }
}
