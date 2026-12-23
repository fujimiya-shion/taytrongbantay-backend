<?php

declare(strict_types=1);

namespace App\Module\Identity\Infrastructure\Image;

use App\Module\Identity\Domain\Exception\InvalidAvatarImageException;
use App\Module\Identity\Domain\Port\Out\Image\AvatarImageProcessorInterface;
use GdImage;

final class GdAvatarImageProcessor implements AvatarImageProcessorInterface
{
    private const int SIZE = 256;

    private const int QUALITY = 85;

    /** Chặn file nhỏ nhưng bung ra rất lớn trong bộ nhớ (decompression bomb). */
    private const int MAX_PIXELS = 25_000_000;

    private const array TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

    public function toAvatar(string $contents): string
    {
        $info = @getimagesizefromstring($contents);

        if ($info === false || ! in_array($info[2], self::TYPES, true) || $info[0] < 1 || $info[1] < 1) {
            throw InvalidAvatarImageException::unreadable();
        }

        [$width, $height, $type] = $info;

        if ($width * $height > self::MAX_PIXELS) {
            throw InvalidAvatarImageException::tooManyPixels();
        }

        $source = @imagecreatefromstring($contents);

        if ($source === false) {
            throw InvalidAvatarImageException::unreadable();
        }

        $avatar = imagecreatetruecolor(self::SIZE, self::SIZE);
        // Giữ nền trong suốt của PNG / WebP
        imagealphablending($avatar, false);
        imagesavealpha($avatar, true);

        $side = min($width, $height);
        imagecopyresampled(
            $avatar, $source,
            0, 0, intdiv($width - $side, 2), intdiv($height - $side, 2),
            self::SIZE, self::SIZE, $side, $side,
        );

        if ($type === IMAGETYPE_JPEG) {
            $avatar = $this->upright($avatar, $contents);
        }

        ob_start();
        imagewebp($avatar, null, self::QUALITY);

        return (string) ob_get_clean();
    }

    /**
     * Ảnh chụp bằng điện thoại thường lưu nằm ngang kèm cờ EXIF Orientation; xoay thật vì WebP xuất ra không còn EXIF.
     */
    private function upright(GdImage $image, string $contents): GdImage
    {
        $stream = fopen('php://temp', 'r+b');
        fwrite($stream, $contents);
        rewind($stream);
        $exif = @exif_read_data($stream);
        fclose($stream);

        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        // Góc ngược chiều kim đồng hồ
        $image = match ($orientation) {
            3, 4 => imagerotate($image, 180, 0),
            5, 6 => imagerotate($image, -90, 0),
            7, 8 => imagerotate($image, 90, 0),
            default => $image,
        };

        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }

        return $image;
    }
}
