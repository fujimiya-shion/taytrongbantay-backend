<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Exception;

use App\Core\Exception\BusinessException;

/**
 * Link xác thực sai chữ ký, sai hash email hoặc tài khoản không tồn tại.
 */
final class InvalidVerificationLinkException extends BusinessException
{
    public function __construct()
    {
        parent::__construct('The verification link is invalid', errors: ['link' => ['invalid']]);
    }

    public function status(): int
    {
        return 403;
    }
}
