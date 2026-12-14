<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Strategy;

use App\Module\Identity\Application\Command\ChangePasswordCommand;
use App\Module\Identity\Application\Command\UpdateProfileCommand;
use App\Module\Identity\Application\Output\UserProfileOutput;
use App\Module\Identity\Domain\Model\User;
use App\Module\Identity\Domain\Port\Out\Persistence\UserRepositoryInterface;
use App\Shared\Security\PasswordHasher;
use Illuminate\Foundation\Auth\User as Authenticatable;

final class UserProfileStrategy implements AccountProfileStrategyInterface
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
    ) {}

    public function supports(Authenticatable $account): bool
    {
        return $account instanceof User;
    }

    public function getProfile(Authenticatable $account): UserProfileOutput
    {
        /** @var User $user */
        $user = $this->users->findById($account->getKey());

        return new UserProfileOutput($user);
    }

    public function updateProfile(UpdateProfileCommand $command): UserProfileOutput
    {
        $hasChurchOther = $command->churchOther !== null && $command->churchOther !== '';

        /** @var User $user */
        $user = $this->users->update($command->account->getKey(), [
            'name' => $command->fullName,
            'full_name' => $command->fullName,
            'church_id' => $hasChurchOther ? null : $command->churchId,
            'church_other' => $hasChurchOther ? $command->churchOther : null,
            'birth_date' => $command->birthDate,
        ]);

        return new UserProfileOutput($user);
    }

    public function changePassword(ChangePasswordCommand $command): void
    {
        $this->users->update($command->account->getKey(), [
            'password' => PasswordHasher::hash($command->newPassword),
        ]);
    }
}
