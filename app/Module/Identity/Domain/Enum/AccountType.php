<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Enum;

enum AccountType: string
{
    case Youth = 'youth';
    case Mentor = 'mentor';
}
