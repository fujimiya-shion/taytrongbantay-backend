<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Exception;

use App\Core\Exception\BusinessException;

final class InvalidCurrentPasswordException extends BusinessException
{
    public function __construct()
    {
        parent::__construct(
            message: 'The current password is incorrect',
            errors: ['current_password' => ['The current password is incorrect']],
        );
    }
}
