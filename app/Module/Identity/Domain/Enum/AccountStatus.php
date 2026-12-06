<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Enum;

enum AccountStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Rejected = 'rejected';
    case Locked = 'locked';
}
