<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Exception;

use App\Core\Exception\BusinessException;

/**
 * Sai mật khẩu 5 lần trong 15 phút (theo email + IP): tạm khoá đăng nhập.
 */
final class TooManyLoginAttemptsException extends BusinessException
{
    public function __construct(public readonly int $retryAfterSeconds)
    {
        parent::__construct('Too many sign-in attempts, please try again later', errors: [
            'email' => ["Try again in {$retryAfterSeconds} seconds"],
        ]);
    }

    public function status(): int
    {
        return 429;
    }
}
