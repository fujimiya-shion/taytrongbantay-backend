<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Exception;

use App\Core\Exception\BusinessException;

final class UnsupportedAccountTypeException extends BusinessException
{
    public function __construct(string $accountType)
    {
        parent::__construct(
            message: "Unsupported account type: {$accountType}",
            errors: ['account_type' => ["Unsupported account type: {$accountType}"]],
        );
    }
}
