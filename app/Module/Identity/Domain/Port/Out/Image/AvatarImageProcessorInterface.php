<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Port\Out\Image;

use App\Module\Identity\Domain\Exception\InvalidAvatarImageException;

interface AvatarImageProcessorInterface
{
    /**
     * Cắt vuông ở giữa, thu về 256×256, xoay đúng chiều và bỏ metadata (EXIF có thể chứa vị trí chụp).
     *
     * @param  string  $contents  Nội dung file JPG / PNG / WebP
     * @return string Nội dung ảnh WebP
     *
     * @throws InvalidAvatarImageException
     */
    public function toAvatar(string $contents): string;
}
