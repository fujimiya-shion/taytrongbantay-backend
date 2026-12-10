<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Exception;

use App\Core\Exception\BusinessException;

/**
 * Link đặt lại mật khẩu sai, đã hết hạn, đã dùng hoặc email không tồn tại.
 * Cố ý không phân biệt các trường hợp để không lộ email nào đã đăng ký.
 */
final class InvalidPasswordResetTokenException extends BusinessException
{
    public function __construct()
    {
        parent::__construct('The password reset link is invalid or has expired', errors: [
            'token' => ['The password reset link is invalid or has expired'],
        ]);
    }
}
