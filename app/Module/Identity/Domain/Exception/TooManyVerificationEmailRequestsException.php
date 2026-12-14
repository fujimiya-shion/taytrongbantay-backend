<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Exception;

use App\Core\Exception\BusinessException;

/**
 * Gửi lại email xác thực quá nhiều lần trong thời gian ngắn.
 */
final class TooManyVerificationEmailRequestsException extends BusinessException
{
    public function __construct(public readonly int $retryAfterSeconds)
    {
        parent::__construct('Too many verification email requests, please try again later', errors: [
            'email' => ["Try again in {$retryAfterSeconds} seconds"],
        ]);
    }

    public function status(): int
    {
        return 429;
    }
}
