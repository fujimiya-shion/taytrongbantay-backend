<?php

declare(strict_types=1);

namespace App\Module\Identity\Infrastructure\Persistence\Implementation;

use App\Core\Repository\BasePersistenceRepository;
use App\Core\Support\Criteria\QueryCriteria;
use App\Module\Identity\Domain\Model\User;
use App\Module\Identity\Domain\Port\Out\Persistence\UserRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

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

    public function revokeTokens(int|string $id): void
    {
        if (! Schema::hasTable('personal_access_tokens')) {
            return;
        }

        DB::table('personal_access_tokens')
            ->where('tokenable_type', $this->model->getMorphClass())
            ->where('tokenable_id', $id)
            ->delete();
    }
}
