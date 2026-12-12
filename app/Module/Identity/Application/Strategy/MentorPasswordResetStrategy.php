<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Strategy;

use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Port\Out\Persistence\MentorRepositoryInterface;
use Illuminate\Foundation\Auth\User as Authenticatable;

final class MentorPasswordResetStrategy implements PasswordResetStrategyInterface
{
    public function __construct(
        private readonly MentorRepositoryInterface $mentorRepository,
    ) {}

    public function supports(AccountType $accountType): bool
    {
        return $accountType === AccountType::Mentor;
    }

    public function brokerName(): string
    {
        return 'mentors';
    }

    public function updatePassword(Authenticatable $account, string $hashedPassword): void
    {
        $this->mentorRepository->update($account->getKey(), ['password' => $hashedPassword]);
    }

    public function revokeTokens(Authenticatable $account): void
    {
        $this->mentorRepository->revokeTokens($account->getKey());
    }
}
