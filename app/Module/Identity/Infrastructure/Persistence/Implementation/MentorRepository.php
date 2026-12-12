<?php

declare(strict_types=1);

namespace App\Module\Identity\Infrastructure\Persistence\Implementation;

use App\Core\Repository\BasePersistenceRepository;
use App\Core\Support\Criteria\QueryCriteria;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Port\Out\Persistence\MentorRepositoryInterface;
use Carbon\CarbonInterface;

final class MentorRepository extends BasePersistenceRepository implements MentorRepositoryInterface
{
    public function __construct(Mentor $model)
    {
        parent::__construct($model);
    }

    public function findByEmail(string $email): ?Mentor
    {
        $mentor = $this->first(QueryCriteria::make()->where('email', $email));

        return $mentor instanceof Mentor ? $mentor : null;
    }

    public function findForUpdate(int $id): ?Mentor
    {
        $mentor = $this->model->newQuery()->whereKey($id)->lockForUpdate()->first();

        return $mentor instanceof Mentor ? $mentor : null;
    }

    public function createTransferred(array $attributes, CarbonInterface $registeredAt): Mentor
    {
        $mentor = new Mentor($attributes);
        // Đặt created_at trước khi lưu thì Eloquent giữ nguyên, chỉ tự đặt updated_at.
        $mentor->setCreatedAt($registeredAt);
        $mentor->save();

        return $mentor;
    }
}
