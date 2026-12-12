<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Strategy;

use App\Module\Identity\Domain\Enum\AccountType;
use Illuminate\Foundation\Auth\User as Authenticatable;

interface PasswordResetStrategyInterface
{
    public function supports(AccountType $accountType): bool;

    public function brokerName(): string;

    public function updatePassword(Authenticatable $account, string $hashedPassword): void;

    public function revokeTokens(Authenticatable $account): void;
}
