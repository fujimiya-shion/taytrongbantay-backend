<?php

declare(strict_types=1);

namespace App\Module\Catalog\Application\UseCase;

use App\Core\Support\Criteria\QueryCriteria;
use App\Module\Catalog\Application\Command\UpdateChurchCommand;
use App\Module\Catalog\Application\Output\UpdateChurchOutput;
use App\Module\Catalog\Domain\Enum\ChurchLevel;
use App\Module\Catalog\Domain\Exception\InvalidParentChurchException;
use App\Module\Catalog\Domain\Model\Church;
use App\Module\Catalog\Domain\Port\Out\Persistence\ChurchRepositoryInterface;
use App\Shared\UseCase\UseCase;

final class UpdateChurchUseCase implements UseCase
{
    public function __construct(private readonly ChurchRepositoryInterface $churches) {}

    public function execute(UpdateChurchCommand $command): UpdateChurchOutput
    {
        if ($command->parentId === $command->id) {
            throw InvalidParentChurchException::isItself();
        }

        if ($command->parentId !== null) {
            CreateChurchUseCase::assertValidParent($command->level, $this->churches->findById($command->parentId));
        }

        // Đổi cấp của chi hội đang có hội nhánh / điểm nhóm sẽ làm chúng có cha không hợp lệ.
        if ($command->level !== ChurchLevel::ChiHoi
            && $this->churches->count(QueryCriteria::make()->where('parent_id', $command->id)) > 0) {
            throw InvalidParentChurchException::hasChildren();
        }

        /** @var Church $church */
        $church = $this->churches->update($command->id, [
            'name' => $command->name,
            'level' => $command->level,
            'parent_id' => $command->parentId,
            'province' => $command->province,
            'ward' => $command->ward,
        ]);

        return new UpdateChurchOutput($church);
    }
}
