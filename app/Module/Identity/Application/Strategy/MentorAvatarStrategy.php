<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Strategy;

use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Port\Out\Persistence\MentorRepositoryInterface;
use Illuminate\Foundation\Auth\User as Authenticatable;

final class MentorAvatarStrategy implements AccountAvatarStrategyInterface
{
    public function __construct(
        private readonly MentorRepositoryInterface $mentors,
    ) {}

    public function supports(Authenticatable $account): bool
    {
        return $account instanceof Mentor;
    }

    public function currentPath(Authenticatable $account): ?string
    {
        return $this->mentors->findById($account->getKey())?->avatar;
    }

    public function savePath(Authenticatable $account, ?string $path): Mentor
    {
        /** @var Mentor $updated */
        $updated = $this->mentors->update($account->getKey(), ['avatar' => $path]);

        return $updated;
    }
}
