<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Strategy;

use App\Module\Identity\Domain\Model\User;
use App\Module\Identity\Domain\Port\Out\Persistence\UserRepositoryInterface;
use Illuminate\Foundation\Auth\User as Authenticatable;

final class UserAvatarStrategy implements AccountAvatarStrategyInterface
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
    ) {}

    public function supports(Authenticatable $account): bool
    {
        return $account instanceof User;
    }

    public function currentPath(Authenticatable $account): ?string
    {
        return $this->users->findById($account->getKey())?->avatar;
    }

    public function savePath(Authenticatable $account, ?string $path): User
    {
        /** @var User $updated */
        $updated = $this->users->update($account->getKey(), ['avatar' => $path]);

        return $updated;
    }
}
