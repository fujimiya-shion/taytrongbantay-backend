<?php

declare(strict_types=1);

namespace App\Module\Catalog\Infrastructure\Messaging\Job;

use App\Module\Catalog\Application\Command\ImportChurchesCommand;
use App\Module\Catalog\Application\Output\ImportChurchesOutput;
use App\Module\Catalog\Application\UseCase\ImportChurchesUseCase;
use App\Module\Catalog\Domain\Exception\InvalidChurchFileException;
use App\Shared\Storage\MediaStorageInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Import file Hội thánh đã tải lên disk `media`, rồi xoá file và ghi kết quả vào cache cho màn import (#112).
 * Chỉ giữ kết quả của lần import gần nhất.
 */
class ImportChurchesJob implements ShouldQueue
{
    use Queueable;

    public const string CACHE_KEY = 'catalog.church_import';

    public int $tries = 1;

    /** Phải nhỏ hơn `retry_after` (90 giây) trong config/queue.php. */
    public int $timeout = 80;

    /**
     * @param  string  $path  đường dẫn trên disk `media`
     * @param  string  $fileName  tên file Admin đã chọn
     */
    public function __construct(
        private readonly string $path,
        private readonly string $fileName,
    ) {}

    /**
     * Ghi trạng thái "đang xử lý"; tự hết hạn để màn import không bị khoá mãi khi job không chạy được.
     */
    public static function markAsProcessing(string $fileName): void
    {
        Cache::put(self::CACHE_KEY, ['file' => $fileName, 'output' => null, 'error' => null], now()->addHour());
    }

    public function handle(ImportChurchesUseCase $useCase, MediaStorageInterface $media): void
    {
        // Worker có thể chạy ở máy khác nên chép file về máy này để đọc.
        $localPath = sys_get_temp_dir().'/'.basename($this->path);

        try {
            file_put_contents($localPath, Storage::disk('media')->readStream($this->path));

            $this->saveResult(output: $useCase->execute(new ImportChurchesCommand($localPath)));
        } catch (InvalidChurchFileException $exception) {
            $this->saveResult(error: $exception->getMessage());
        } finally {
            @unlink($localPath);
        }

        $media->delete($this->path);
    }

    /** Lỗi ngoài dự kiến hoặc quá thời gian: import đã rollback, Admin phải tải file lại. */
    public function failed(?Throwable $exception): void
    {
        $this->saveResult(error: __('catalog::church_import.page.failed'));

        app(MediaStorageInterface::class)->delete($this->path);
    }

    private function saveResult(?ImportChurchesOutput $output = null, ?string $error = null): void
    {
        Cache::put(self::CACHE_KEY, [
            'file' => $this->fileName,
            // Cache không lưu object (config cache.serializable_classes = false).
            'output' => $output === null ? null : get_object_vars($output),
            'error' => $error,
        ], now()->addWeek());
    }
}
