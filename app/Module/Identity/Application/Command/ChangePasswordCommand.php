<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Command;

use App\Shared\Command\BaseCommand;
use Illuminate\Foundation\Auth\User as Authenticatable;

final readonly class ChangePasswordCommand extends BaseCommand
{
    public function __construct(
        public Authenticatable $account,
        public string $currentPassword,
        public string $newPassword,
    ) {}
}
