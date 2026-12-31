<?php

declare(strict_types=1);

namespace App\Module\Catalog\Infrastructure\Messaging;

use App\Module\Catalog\Domain\Port\Out\Queue\ChurchImportQueueInterface;
use App\Module\Catalog\Infrastructure\Messaging\Job\ImportChurchesJob;
use Illuminate\Support\Facades\Cache;

final class ChurchImportQueue implements ChurchImportQueueInterface
{
    public function push(string $path, string $fileName): void
    {
        ImportChurchesJob::markAsProcessing($fileName);
        ImportChurchesJob::dispatch($path, $fileName);
    }

    public function latest(): ?array
    {
        return Cache::get(ImportChurchesJob::CACHE_KEY);
    }
}
