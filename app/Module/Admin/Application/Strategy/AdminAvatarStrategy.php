<?php

declare(strict_types=1);

namespace App\Module\Admin\Application\Strategy;

use App\Module\Admin\Domain\Model\Admin;
use App\Module\Admin\Domain\Port\Out\Persistence\AdminRepositoryInterface;
use App\Module\Identity\Application\Strategy\AccountAvatarStrategyInterface;
use Illuminate\Foundation\Auth\User as Authenticatable;

final class AdminAvatarStrategy implements AccountAvatarStrategyInterface
{
    public function __construct(
        private readonly AdminRepositoryInterface $admins,
    ) {}

    public function supports(Authenticatable $account): bool
    {
        return $account instanceof Admin;
    }

    public function currentPath(Authenticatable $account): ?string
    {
        return $this->admins->findById($account->getKey())?->avatar;
    }

    public function savePath(Authenticatable $account, ?string $path): Admin
    {
        /** @var Admin $updated */
        $updated = $this->admins->update($account->getKey(), ['avatar' => $path]);

        return $updated;
    }
}
