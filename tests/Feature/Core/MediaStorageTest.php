<?php

declare(strict_types=1);

namespace Tests\Feature\Core;

use App\Shared\Storage\MediaStorageInterface;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class MediaStorageTest extends TestCase
{
    private const string PATH = 'public/avatars/a.png';

    public function test_puts_returns_url_and_deletes_through_the_port(): void
    {
        Storage::fake('media', ['url' => 'https://cdn.example.com']);
        $media = $this->media();

        $media->put(self::PATH, 'image');

        Storage::disk('media')->assertExists(self::PATH, 'image');
        $this->assertSame('https://cdn.example.com/'.self::PATH, $media->url(self::PATH));

        $media->delete(self::PATH);
        $media->delete(self::PATH);

        Storage::disk('media')->assertMissing(self::PATH);
    }

    public function test_accepts_a_stream(): void
    {
        Storage::fake('media');
        $stream = fopen('php://temp', 'r+b');
        fwrite($stream, 'streamed');
        rewind($stream);

        $this->media()->put(self::PATH, $stream);

        Storage::disk('media')->assertExists(self::PATH, 'streamed');
    }

    public function test_refuses_a_public_url_for_a_private_file(): void
    {
        Storage::fake('media');

        $this->expectException(InvalidArgumentException::class);

        $this->media()->url('private/report.pdf');
    }

    public function test_local_driver_serves_private_files_only_with_a_signed_url(): void
    {
        $path = 'private/media-storage-test.txt';
        $media = $this->media();
        $media->put($path, 'secret');

        try {
            $this->get('/media/'.$path)->assertForbidden();
            $this->get($media->temporaryUrl($path, now()->addMinute()))->assertOk();
        } finally {
            $media->delete($path);
        }
    }

    /**
     * Cùng một code, chỉ khác giá trị env của từng nhà cung cấp.
     *
     * @param  array<string, string>  $env
     */
    #[DataProvider('providers')]
    public function test_switching_provider_only_needs_env(array $env, string $url, string $temporaryUrlPrefix): void
    {
        $this->useMediaEnv($env);

        $this->assertSame($url, $this->media()->url(self::PATH));

        $temporaryUrl = $this->media()->temporaryUrl('private/a.pdf', now()->addMinutes(5));
        $this->assertStringStartsWith($temporaryUrlPrefix.'?', $temporaryUrl);
        $this->assertStringContainsString('X-Amz-Signature=', $temporaryUrl);

        $client = Storage::disk('media')->getClient();
        $this->assertSame('when_required', $client->getConfig('request_checksum_calculation'));
        $this->assertSame('when_required', $client->getConfig('response_checksum_validation'));
    }

    /**
     * @return array<string, array{array<string, string>, string, string}>
     */
    public static function providers(): array
    {
        return [
            'AWS S3' => [
                ['REGION' => 'ap-southeast-1', 'URL' => 'https://cdn.example.com'],
                'https://cdn.example.com/public/avatars/a.png',
                'https://media.s3.ap-southeast-1.amazonaws.com/private/a.pdf',
            ],
            'Cloudflare R2' => [
                ['REGION' => 'auto', 'ENDPOINT' => 'https://acc.r2.cloudflarestorage.com', 'URL' => 'https://media.example.com'],
                'https://media.example.com/public/avatars/a.png',
                'https://media.acc.r2.cloudflarestorage.com/private/a.pdf',
            ],
            'MinIO' => [
                [
                    'REGION' => 'us-east-1',
                    'ENDPOINT' => 'http://minio:9000',
                    'USE_PATH_STYLE_ENDPOINT' => 'true',
                    'URL' => 'http://localhost:9100/media',
                    'TEMPORARY_URL_ENDPOINT' => 'http://localhost:9100',
                ],
                'http://localhost:9100/media/public/avatars/a.png',
                'http://localhost:9100/media/private/a.pdf',
            ],
        ];
    }

    private function media(): MediaStorageInterface
    {
        return $this->app->make(MediaStorageInterface::class);
    }

    /**
     * Nạp lại config/filesystems.php với bộ env của một nhà cung cấp.
     *
     * @param  array<string, string>  $env
     */
    private function useMediaEnv(array $env): void
    {
        $env += ['ENDPOINT' => '', 'USE_PATH_STYLE_ENDPOINT' => 'false', 'TEMPORARY_URL_ENDPOINT' => ''];
        $env += ['DRIVER' => 's3', 'KEY' => 'key', 'SECRET' => 'secret', 'BUCKET' => 'media'];
        $previous = [];

        foreach ($env as $name => $value) {
            $previous[$name] = $_SERVER["MEDIA_DISK_{$name}"] ?? null;
            $_SERVER["MEDIA_DISK_{$name}"] = $value;
        }

        try {
            config(['filesystems' => require config_path('filesystems.php')]);
        } finally {
            foreach ($previous as $name => $value) {
                if ($value === null) {
                    unset($_SERVER["MEDIA_DISK_{$name}"]);
                } else {
                    $_SERVER["MEDIA_DISK_{$name}"] = $value;
                }
            }
        }

        Storage::forgetDisk('media');
    }
}
