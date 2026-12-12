<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Strategy;

use App\Module\Identity\Application\Command\LoginAccountCommand;
use App\Module\Identity\Application\Command\LogoutAccountCommand;
use App\Module\Identity\Application\Output\LoginMentorOutput;
use App\Module\Identity\Domain\Enum\AccountStatus;
use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Exception\AccountNotActiveException;
use App\Module\Identity\Domain\Exception\InvalidCredentialsException;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Port\Out\Persistence\MentorRepositoryInterface;
use App\Shared\Security\PasswordHasher;

final class MentorAuthenticationStrategy implements AccountAuthenticationStrategyInterface
{
    public function __construct(
        private readonly MentorRepositoryInterface $mentors,
    ) {}

    public function supports(AccountType $accountType): bool
    {
        return $accountType === AccountType::Mentor;
    }

    public function login(LoginAccountCommand $command): LoginMentorOutput
    {
        $mentor = $this->mentors->findByEmail($command->email);

        if ($mentor === null || ! PasswordHasher::matches($command->password, $mentor->getAuthPassword())) {
            throw new InvalidCredentialsException;
        }

        // Mật khẩu đúng nhưng chưa được duyệt / bị từ chối / bị khoá: báo rõ trạng thái, không cấp token.
        if ($mentor->status !== AccountStatus::Active) {
            throw new AccountNotActiveException($mentor->status);
        }

        return new LoginMentorOutput($mentor, $mentor->createToken(config('identity.login.token_name'))->plainTextToken);
    }

    public function logout(LogoutAccountCommand $command): void
    {
        if ($command->tokenId === null) {
            return;
        }

        /** @var Mentor|null $mentor */
        $mentor = $this->mentors->findById($command->accountId);

        $mentor?->tokens()->whereKey($command->tokenId)->delete();
    }
}
