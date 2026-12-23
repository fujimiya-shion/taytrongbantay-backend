<?php

declare(strict_types=1);

namespace App\Module\Identity\Test\Unit;

use App\Module\Identity\Domain\Exception\InvalidAvatarImageException;
use App\Module\Identity\Infrastructure\Image\GdAvatarImageProcessor;
use GdImage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GdAvatarImageProcessorTest extends TestCase
{
    /**
     * @return array<string, array{0: callable}>
     */
    public static function formats(): array
    {
        return ['jpg' => ['imagejpeg'], 'png' => ['imagepng'], 'webp' => ['imagewebp']];
    }

    #[DataProvider('formats')]
    public function test_crops_and_resizes_to_a_square_webp(callable $encode): void
    {
        $info = getimagesizefromstring($this->process($this->encode($this->image(600, 300), $encode)));

        $this->assertSame([256, 256, IMAGETYPE_WEBP], [$info[0], $info[1], $info[2]]);
    }

    public function test_keeps_transparency(): void
    {
        $image = imagecreatetruecolor(50, 50);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));

        $avatar = imagecreatefromstring($this->process($this->encode($image, 'imagepng')));

        $this->assertSame(127, imagecolorsforindex($avatar, imagecolorat($avatar, 128, 128))['alpha']);
    }

    /**
     * Ảnh gốc có góc trên trái màu đỏ; giá trị là góc phải có màu đỏ sau khi xoay theo EXIF.
     *
     * @return array<string, array{0: int, 1: string}>
     */
    public static function orientations(): array
    {
        return [
            'normal' => [1, 'top-left'],
            'mirrored' => [2, 'top-right'],
            'rotated 180' => [3, 'bottom-right'],
            'flipped' => [4, 'bottom-left'],
            'transposed' => [5, 'top-left'],
            'rotated 90 cw' => [6, 'top-right'],
            'transversed' => [7, 'bottom-right'],
            'rotated 90 ccw' => [8, 'bottom-left'],
        ];
    }

    #[DataProvider('orientations')]
    public function test_applies_exif_orientation(int $orientation, string $expectedCorner): void
    {
        $image = $this->image(400, 400);
        imagefilledrectangle($image, 0, 0, 199, 199, imagecolorallocate($image, 255, 0, 0));
        $jpeg = $this->encode($image, 'imagejpeg');
        // Chèn segment EXIF tối thiểu (TIFF big-endian, một tag Orientation) ngay sau marker mở đầu JPEG.
        $tiff = "MM\0\x2A\0\0\0\x08\0\x01\x01\x12\0\x03\0\0\0\x01\0".chr($orientation)."\0\0\0\0\0\0";
        $exif = "Exif\0\0".$tiff;
        $jpeg = substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);

        $avatar = imagecreatefromstring($this->process($jpeg));

        $red = [];
        foreach (['top-left' => [40, 40], 'top-right' => [215, 40], 'bottom-left' => [40, 215], 'bottom-right' => [215, 215]] as $corner => [$x, $y]) {
            $color = imagecolorsforindex($avatar, imagecolorat($avatar, $x, $y));
            if ($color['red'] > 200 && $color['blue'] < 80) {
                $red[] = $corner;
            }
        }
        $this->assertSame([$expectedCorner], $red);
    }

    public function test_rejects_corrupt_unsupported_and_oversized_images(): void
    {
        $png = $this->encode($this->image(10, 10), 'imagepng');
        // Header PNG khai kích thước 20000×20000 nhưng file rất nhỏ
        $bomb = substr_replace($png, pack('NN', 20000, 20000), 16, 8);

        foreach ([
            'text' => 'not an image',
            'gif' => $this->encode($this->image(10, 10), 'imagegif'),
            'truncated' => substr($png, 0, 40),
            'bomb' => $bomb,
        ] as $case => $contents) {
            try {
                $this->process($contents);
                $this->fail("Expected [{$case}] to be rejected");
            } catch (InvalidAvatarImageException $exception) {
                $this->assertArrayHasKey('avatar', $exception->errors());
            }
        }
    }

    private function process(string $contents): string
    {
        return (new GdAvatarImageProcessor)->toAvatar($contents);
    }

    private function image(int $width, int $height): GdImage
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 0, 0, 255));

        return $image;
    }

    private function encode(GdImage $image, callable $encode): string
    {
        ob_start();
        $encode($image);

        return (string) ob_get_clean();
    }
}
