<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Port\Out\Persistence;

use App\Core\Repository\ReadRepositoryInterface;
use App\Core\Repository\WriteRepositoryInterface;
use App\Module\Identity\Domain\Model\Mentor;

interface MentorRepositoryInterface extends ReadRepositoryInterface, WriteRepositoryInterface
{
    public function findByEmail(string $email): ?Mentor;

    public function revokeTokens(int|string $id): void;
}
