<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Event;

use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class AccountRegistered
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly User|Mentor $account,
        public readonly AccountType $accountType,
    ) {}
}
