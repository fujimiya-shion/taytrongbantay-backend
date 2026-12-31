<?php

declare(strict_types=1);

namespace App\Module\Catalog\Application\UseCase;

use App\Module\Catalog\Application\Command\QueueChurchImportCommand;
use App\Module\Catalog\Domain\Port\Out\Queue\ChurchImportQueueInterface;
use App\Shared\Output\VoidOutput;
use App\Shared\Storage\MediaStorageInterface;
use App\Shared\UseCase\UseCase;
use Illuminate\Support\Str;
use Throwable;

/**
 * Nhận file danh sách Hội thánh Admin tải lên (#112): lưu tạm lên media disk rồi đưa vào hàng đợi.
 * Import thật do ImportChurchesUseCase làm khi worker chạy.
 */
final class QueueChurchImportUseCase implements UseCase
{
    public function __construct(
        private readonly MediaStorageInterface $media,
        private readonly ChurchImportQueueInterface $queue,
    ) {}

    public function execute(QueueChurchImportCommand $command): VoidOutput
    {
        // Giữ đuôi file vì bộ đọc dựa vào đó để phân biệt CSV / XLSX.
        $path = 'imports/churches/'.Str::ulid().'.'.pathinfo($command->fileName, PATHINFO_EXTENSION);
        $this->media->put($path, $command->contents);

        try {
            $this->queue->push($path, $command->fileName);
        } catch (Throwable $exception) {
            $this->media->delete($path);

            throw $exception;
        }

        return new VoidOutput;
    }
}
