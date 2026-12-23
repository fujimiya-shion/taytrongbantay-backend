<?php

declare(strict_types=1);

namespace App\Core\Storage;

use App\Shared\Storage\MediaStorageInterface;
use DateTimeInterface;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

/**
 * Lưu file vào disk `media` (config/filesystems.php).
 */
final class FilesystemMediaStorage implements MediaStorageInterface
{
    private const string DISK = 'media';

    public function put(string $path, mixed $contents): void
    {
        // Không truyền visibility: quyền đọc công khai do bucket policy / CDN quyết định, không dùng ACL (R2 không có ACL).
        Storage::disk(self::DISK)->put($path, $contents);
    }

    public function delete(string $path): void
    {
        Storage::disk(self::DISK)->delete($path);
    }

    public function url(string $path): string
    {
        if (! str_starts_with($path, self::PUBLIC_PREFIX)) {
            throw new InvalidArgumentException(
                "File [{$path}] không nằm dưới [".self::PUBLIC_PREFIX.'] nên không có URL công khai; dùng temporaryUrl().'
            );
        }

        return Storage::disk(self::DISK)->url($path);
    }

    public function temporaryUrl(string $path, DateTimeInterface $expiresAt): string
    {
        $config = config('filesystems.disks.'.self::DISK);

        // Chữ ký S3 gồm cả host. Khi app gọi storage qua địa chỉ nội bộ (minio:9000) thì phải ký bằng địa chỉ trình duyệt mở được.
        $disk = empty($config['temporary_url_endpoint'])
            ? Storage::disk(self::DISK)
            : Storage::build([...$config, 'endpoint' => $config['temporary_url_endpoint']]);

        return $disk->temporaryUrl($path, $expiresAt);
    }
}
