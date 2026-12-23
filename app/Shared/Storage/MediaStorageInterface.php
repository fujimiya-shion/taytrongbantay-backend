<?php

declare(strict_types=1);

namespace App\Shared\Storage;

use DateTimeInterface;

/**
 * Nơi lưu file người dùng tải lên (ảnh đại diện, ảnh / âm thanh câu hỏi, ảnh bìa...).
 *
 * Use case chỉ gọi qua interface này, không gọi thẳng Storage:: và không biết nhà cung cấp (S3, R2, MinIO...).
 * File ai cũng xem được phải nằm dưới PUBLIC_PREFIX; file còn lại chỉ đọc được qua temporaryUrl().
 */
interface MediaStorageInterface
{
    public const string PUBLIC_PREFIX = 'public/';

    /**
     * Lưu file, ghi đè nếu đã có. Lỗi lưu trữ thì ném exception, không trả false.
     *
     * @param  string|resource  $contents
     */
    public function put(string $path, mixed $contents): void;

    /** Xoá file; file không tồn tại thì bỏ qua. */
    public function delete(string $path): void;

    /** URL công khai (CDN). Chỉ nhận đường dẫn dưới PUBLIC_PREFIX. */
    public function url(string $path): string;

    /** URL có chữ ký, hết hạn lúc $expiresAt, dùng cho file riêng tư. */
    public function temporaryUrl(string $path, DateTimeInterface $expiresAt): string;
}
