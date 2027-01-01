<?php

declare(strict_types=1);

namespace App\Module\Catalog\Application\UseCase;

use App\Module\Catalog\Application\Command\SetChurchVisibilityCommand;
use App\Module\Catalog\Domain\Port\Out\Persistence\ChurchRepositoryInterface;
use App\Shared\Output\VoidOutput;
use App\Shared\UseCase\UseCase;

/**
 * Ẩn / hiện Hội thánh thay cho xoá (US #43). Tài khoản đang thuộc Hội thánh bị ẩn giữ nguyên liên kết;
 * hội nhánh / điểm nhóm trực thuộc không bị ẩn theo.
 */
final class SetChurchVisibilityUseCase implements UseCase
{
    public function __construct(private readonly ChurchRepositoryInterface $churches) {}

    public function execute(SetChurchVisibilityCommand $command): VoidOutput
    {
        $this->churches->update($command->id, ['is_active' => $command->isActive]);

        return new VoidOutput;
    }
}
