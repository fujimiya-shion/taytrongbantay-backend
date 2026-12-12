<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Exception;

use App\Core\Exception\BusinessException;

/**
 * Link xác thực đúng nhưng đã quá 24 giờ: frontend hiện nút gửi lại (AC2 của #34).
 */
final class VerificationLinkExpiredException extends BusinessException
{
    public function __construct()
    {
        parent::__construct('The verification link has expired', errors: ['link' => ['expired']]);
    }

    public function status(): int
    {
        return 410;
    }
}
