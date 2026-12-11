<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Strategy;

use App\Module\Identity\Application\Command\LoginAccountCommand;
use App\Module\Identity\Application\Command\LogoutAccountCommand;
use App\Module\Identity\Application\Output\LoginUserOutput;
use App\Module\Identity\Domain\Enum\AccountStatus;
use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Exception\AccountNotActiveException;
use App\Module\Identity\Domain\Exception\InvalidCredentialsException;
use App\Module\Identity\Domain\Model\User;
use App\Module\Identity\Domain\Port\Out\Persistence\UserRepositoryInterface;
use App\Shared\Security\PasswordHasher;

final class YouthAuthenticationStrategy implements AccountAuthenticationStrategyInterface
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
    ) {}

    public function supports(AccountType $accountType): bool
    {
        return $accountType === AccountType::Youth;
    }

    public function login(LoginAccountCommand $command): LoginUserOutput
    {
        $user = $this->users->findByEmail($command->email);

        if ($user === null || ! PasswordHasher::matches($command->password, $user->getAuthPassword())) {
            throw new InvalidCredentialsException;
        }

        // Mật khẩu đúng nhưng chưa được duyệt / bị từ chối / bị khoá: báo rõ trạng thái, không cấp token.
        if ($user->status !== AccountStatus::Active) {
            throw new AccountNotActiveException($user->status);
        }

        return new LoginUserOutput($user, $user->createToken(config('identity.login.token_name'))->plainTextToken);
    }

    public function logout(LogoutAccountCommand $command): void
    {
        if ($command->tokenId === null) {
            return;
        }

        /** @var User|null $user */
        $user = $this->users->findById($command->accountId);

        $user?->tokens()->whereKey($command->tokenId)->delete();
    }
}
