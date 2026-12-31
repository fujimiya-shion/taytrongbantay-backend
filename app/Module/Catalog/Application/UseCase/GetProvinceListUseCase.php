<?php

declare(strict_types=1);

namespace App\Module\Catalog\Application\UseCase;

use App\Module\Catalog\Application\Output\GetProvinceListOutput;
use App\Module\Catalog\Domain\Port\Out\Persistence\ChurchRepositoryInterface;
use App\Shared\Command\VoidCommand;
use App\Shared\UseCase\UseCase;

final class GetProvinceListUseCase implements UseCase
{
    public function __construct(private readonly ChurchRepositoryInterface $churchRepository) {}

    public function execute(VoidCommand $command): GetProvinceListOutput
    {
        return new GetProvinceListOutput($this->churchRepository->provincesOfActiveChurches());
    }
}
