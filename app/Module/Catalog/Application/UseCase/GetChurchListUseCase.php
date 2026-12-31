<?php

declare(strict_types=1);

namespace App\Module\Catalog\Application\UseCase;

use App\Module\Catalog\Application\Command\GetChurchListCommand;
use App\Module\Catalog\Application\Output\GetChurchListOutput;
use App\Module\Catalog\Domain\Port\Out\Persistence\ChurchRepositoryInterface;
use App\Shared\UseCase\UseCase;

final class GetChurchListUseCase implements UseCase
{
    public function __construct(private readonly ChurchRepositoryInterface $churchRepository) {}

    public function execute(GetChurchListCommand $command): GetChurchListOutput
    {
        // Hội thánh bị Admin ẩn không được trả ra (US-03.03, quy tắc 4).
        $criteria = $command->criteria->where('is_active', true);

        return new GetChurchListOutput($this->churchRepository->cursorPaginate($criteria));
    }
}
