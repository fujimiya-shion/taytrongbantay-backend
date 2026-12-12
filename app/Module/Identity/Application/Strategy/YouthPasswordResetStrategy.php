<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Strategy;

use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Port\Out\Persistence\UserRepositoryInterface;
use Illuminate\Foundation\Auth\User as Authenticatable;

final class YouthPasswordResetStrategy implements PasswordResetStrategyInterface
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
    ) {}

    public function supports(AccountType $accountType): bool
    {
        return $accountType === AccountType::Youth;
    }

    public function brokerName(): string
    {
        return 'users';
    }

    public function updatePassword(Authenticatable $account, string $hashedPassword): void
    {
        $this->userRepository->update($account->getKey(), ['password' => $hashedPassword]);
    }

    public function revokeTokens(Authenticatable $account): void
    {
        $this->userRepository->revokeTokens($account->getKey());
    }
}
