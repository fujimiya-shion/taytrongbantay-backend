<?php

declare(strict_types=1);

namespace App\Module\Identity\Infrastructure\Persistence\Implementation;

use App\Core\Repository\BasePersistenceRepository;
use App\Core\Support\Criteria\QueryCriteria;
use App\Module\Identity\Domain\Model\User;
use App\Module\Identity\Domain\Port\Out\Persistence\UserRepositoryInterface;

final class UserRepository extends BasePersistenceRepository implements UserRepositoryInterface
{
    public function __construct(User $model)
    {
        parent::__construct($model);
    }

    public function findByEmail(string $email): ?User
    {
        $user = $this->first(QueryCriteria::make()->where('email', $email));

        return $user instanceof User ? $user : null;
    }
}
