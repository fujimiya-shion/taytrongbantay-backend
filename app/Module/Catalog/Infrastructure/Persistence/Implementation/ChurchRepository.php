<?php

declare(strict_types=1);

namespace App\Module\Catalog\Infrastructure\Persistence\Implementation;

use App\Core\Repository\BasePersistenceRepository;
use App\Module\Catalog\Domain\Model\Church;
use App\Module\Catalog\Domain\Port\Out\Persistence\ChurchRepositoryInterface;

final class ChurchRepository extends BasePersistenceRepository implements ChurchRepositoryInterface
{
    private const int UPSERT_CHUNK_SIZE = 500;

    public function __construct(Church $model)
    {
        parent::__construct($model);
    }

    public function upsertBySourceRef(array $rows): void
    {
        foreach (array_chunk($rows, self::UPSERT_CHUNK_SIZE) as $chunk) {
            $this->query()->upsert($chunk, ['source_ref'], ['name', 'level', 'parent_id', 'province', 'ward']);
        }
    }

    public function provincesOfActiveChurches(): array
    {
        return $this->query()
            ->where('is_active', true)
            ->distinct()
            ->orderBy('province')
            ->pluck('province')
            ->values()
            ->all();
    }
}
