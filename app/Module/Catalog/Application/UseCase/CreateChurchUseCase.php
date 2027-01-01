<?php

declare(strict_types=1);

namespace App\Module\Catalog\Application\UseCase;

use App\Module\Catalog\Application\Command\CreateChurchCommand;
use App\Module\Catalog\Application\Output\CreateChurchOutput;
use App\Module\Catalog\Domain\Enum\ChurchLevel;
use App\Module\Catalog\Domain\Exception\InvalidParentChurchException;
use App\Module\Catalog\Domain\Model\Church;
use App\Module\Catalog\Domain\Port\Out\Persistence\ChurchRepositoryInterface;
use App\Shared\UseCase\UseCase;

/**
 * Admin tự thêm Hội thánh: không có source_ref nên import lại file không đụng tới.
 */
final class CreateChurchUseCase implements UseCase
{
    public function __construct(private readonly ChurchRepositoryInterface $churches) {}

    public function execute(CreateChurchCommand $command): CreateChurchOutput
    {
        if ($command->parentId !== null) {
            self::assertValidParent($command->level, $this->churches->findById($command->parentId));
        }

        /** @var Church $church */
        $church = $this->churches->create([
            'name' => $command->name,
            'level' => $command->level,
            'parent_id' => $command->parentId,
            'province' => $command->province,
            'ward' => $command->ward,
        ]);

        return new CreateChurchOutput($church);
    }

    /**
     * Cùng luật với file import: chỉ hội nhánh / điểm nhóm có cha, và cha phải là chi hội. UpdateChurchUseCase dùng chung.
     */
    public static function assertValidParent(ChurchLevel $level, ?Church $parent): void
    {
        if ($level === ChurchLevel::ChiHoi) {
            throw InvalidParentChurchException::congregationHasParent();
        }

        if ($parent?->level !== ChurchLevel::ChiHoi) {
            throw InvalidParentChurchException::notCongregation((string) $parent?->name);
        }
    }
}
