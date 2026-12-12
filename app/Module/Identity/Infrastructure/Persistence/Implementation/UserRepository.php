<?php

declare(strict_types=1);

namespace App\Module\Identity\Infrastructure\Persistence\Implementation;

use App\Core\Repository\BasePersistenceRepository;
use App\Core\Support\Criteria\QueryCriteria;
use App\Module\Identity\Domain\Model\User;
use App\Module\Identity\Domain\Port\Out\Persistence\UserRepositoryInterface;
use Carbon\CarbonInterface;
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

    public function findForUpdate(int $id): ?User
    {
        $user = $this->model->newQuery()->whereKey($id)->lockForUpdate()->first();

        return $user instanceof User ? $user : null;
    }

    public function createTransferred(array $attributes, CarbonInterface $registeredAt): User
    {
        $user = new User($attributes);
        // Đặt created_at trước khi lưu thì Eloquent giữ nguyên, chỉ tự đặt updated_at.
        $user->setCreatedAt($registeredAt);
        $user->save();

        return $user;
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
