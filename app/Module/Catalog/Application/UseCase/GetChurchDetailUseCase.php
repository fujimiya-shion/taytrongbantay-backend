<?php

declare(strict_types=1);

namespace App\Module\Catalog\Application\UseCase;

use App\Module\Catalog\Application\Command\GetChurchDetailCommand;
use App\Module\Catalog\Application\Output\GetChurchDetailOutput;
use App\Module\Catalog\Domain\Model\Church;
use App\Module\Catalog\Domain\Port\Out\Persistence\ChurchRepositoryInterface;
use App\Shared\UseCase\UseCase;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final class GetChurchDetailUseCase implements UseCase
{
    public function __construct(private readonly ChurchRepositoryInterface $churchRepository) {}

    public function execute(GetChurchDetailCommand $command): GetChurchDetailOutput
    {
        // Hội thánh bị Admin ẩn coi như không có (US-03.03, quy tắc 4).
        $church = $this->churchRepository->findById($command->id, $command->criteria->where('is_active', true));
        if (! $church instanceof Church) {
            throw (new ModelNotFoundException)->setModel(Church::class, [$command->id]);
        }

        return new GetChurchDetailOutput($church);
    }
}
