<?php

declare(strict_types=1);

namespace App\Module\Catalog\Application\UseCase;

use App\Module\Catalog\Application\Output\GetLatestChurchImportOutput;
use App\Module\Catalog\Application\Output\ImportChurchesOutput;
use App\Module\Catalog\Domain\Port\Out\Queue\ChurchImportQueueInterface;
use App\Shared\Command\VoidCommand;
use App\Shared\UseCase\UseCase;

/**
 * Trạng thái và kết quả của lần import Hội thánh gần nhất (#112).
 */
final class GetLatestChurchImportUseCase implements UseCase
{
    public function __construct(private readonly ChurchImportQueueInterface $queue) {}

    public function execute(VoidCommand $command): GetLatestChurchImportOutput
    {
        $import = $this->queue->latest();

        if ($import === null) {
            return new GetLatestChurchImportOutput;
        }

        return new GetLatestChurchImportOutput(
            file: $import['file'],
            output: $import['output'] === null ? null : new ImportChurchesOutput(...$import['output']),
            error: $import['error'],
        );
    }
}
