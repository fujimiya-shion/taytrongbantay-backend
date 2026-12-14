<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Exception;

use App\Core\Exception\BusinessException;

final class InvalidCurrentPasswordException extends BusinessException
{
    public function __construct()
    {
        $message = __('The current password is incorrect');

        parent::__construct(
            message: $message,
            errors: ['current_password' => [$message]],
        );
    }
}
