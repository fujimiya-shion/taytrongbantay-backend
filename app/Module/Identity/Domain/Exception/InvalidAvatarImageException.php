<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Exception;

use App\Core\Exception\BusinessException;

final class InvalidAvatarImageException extends BusinessException
{
    private function __construct(string $message)
    {
        parent::__construct(message: $message, errors: ['avatar' => [$message]]);
    }

    public static function unreadable(): self
    {
        return new self(__('identity::avatar.errors.unreadable'));
    }

    public static function tooManyPixels(): self
    {
        return new self(__('identity::avatar.errors.too_many_pixels'));
    }
}
