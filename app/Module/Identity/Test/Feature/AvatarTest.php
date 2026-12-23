<?php

declare(strict_types=1);

namespace App\Module\Identity\Test\Feature;

use App\Module\Identity\Application\Command\RemoveAvatarCommand;
use App\Module\Identity\Application\UseCase\RemoveAvatarUseCase;
use App\Module\Identity\Domain\Enum\AccountStatus;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** API ảnh đại diện của Thiếu niên và ACHD (US-02.14 #212, task #213). */
class AvatarTest extends TestCase
{
    use RefreshDatabase;

    private const string CDN = 'https://cdn.example.com';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('media', ['url' => self::CDN]);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function accountTypes(): array
    {
        return ['youth' => ['youth'], 'mentor' => ['mentor']];
    }

    public function test_requires_authentication(): void
    {
        $this->postJson('/api/v1/me/avatar')->assertUnauthorized();
        $this->deleteJson('/api/v1/me/avatar')->assertUnauthorized();
    }

    #[DataProvider('accountTypes')]
    public function test_ac1_upload_stores_resized_image_and_profile_shows_it(string $type): void
    {
        $account = $this->account($type);
        $this->withToken($account->createToken('test')->plainTextToken);

        $this->getJson('/api/v1/profile')->assertOk()->assertJsonPath('data.avatar_url', null);

        $file = UploadedFile::fake()->image('me.png', 800, 600)->size(1024);
        $response = $this->postJson('/api/v1/me/avatar', ['avatar' => $file])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.account_type', $type);

        $path = $account->refresh()->avatar;
        $this->assertMatchesRegularExpression('#^public/avatars/[0-9a-f-]{36}\.webp$#', $path);
        $response->assertJsonPath('data.avatar_url', self::CDN.'/'.$path);
        $this->assertSame([256, 256], array_slice(getimagesizefromstring(Storage::disk('media')->get($path)), 0, 2));

        $this->getJson('/api/v1/profile')->assertOk()->assertJsonPath('data.avatar_url', self::CDN.'/'.$path);
    }

    #[DataProvider('accountTypes')]
    public function test_ac1_sign_in_response_includes_avatar_url(string $type): void
    {
        $this->account($type)->forceFill(['avatar' => 'public/avatars/a.webp'])->save();

        $this->postJson('/api/v1/auth/login', [
            'account_type' => $type,
            'email' => 'me@example.com',
            'password' => 'secret1234',
        ])->assertOk()->assertJsonPath('data.account.avatar_url', self::CDN.'/public/avatars/a.webp');
    }

    public function test_uploading_again_deletes_the_previous_file(): void
    {
        $user = $this->account('youth');
        $this->withToken($user->createToken('test')->plainTextToken);

        $this->postJson('/api/v1/me/avatar', ['avatar' => UploadedFile::fake()->image('1.jpg')])->assertOk();
        $first = $user->refresh()->avatar;
        $this->postJson('/api/v1/me/avatar', ['avatar' => UploadedFile::fake()->image('2.webp')])->assertOk();

        $this->assertNotSame($first, $user->refresh()->avatar);
        $this->assertSame([$user->avatar], Storage::disk('media')->allFiles());
    }

    public function test_ac2_invalid_file_is_rejected_and_the_old_avatar_stays(): void
    {
        $user = $this->account('youth');
        $this->withToken($user->createToken('test')->plainTextToken);
        $this->postJson('/api/v1/me/avatar', ['avatar' => UploadedFile::fake()->image('ok.png')])->assertOk();
        $path = $user->refresh()->avatar;

        $invalid = [
            'missing' => null,
            '5 MB' => UploadedFile::fake()->image('big.png')->size(5120),
            'pdf' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
            'corrupt' => UploadedFile::fake()->createWithContent('bad.png', "\x89PNG\r\n\x1a\n broken"),
        ];
        foreach ($invalid as $file) {
            $this->postJson('/api/v1/me/avatar', ['avatar' => $file])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['avatar']);
        }

        $this->assertSame($path, $user->refresh()->avatar);
        Storage::disk('media')->assertExists($path);
    }

    #[DataProvider('accountTypes')]
    public function test_owner_removes_own_avatar(string $type): void
    {
        $account = $this->account($type);
        $this->withToken($account->createToken('test')->plainTextToken);
        $this->postJson('/api/v1/me/avatar', ['avatar' => UploadedFile::fake()->image('a.png')])->assertOk();

        $this->deleteJson('/api/v1/me/avatar')->assertOk()->assertJsonPath('data.avatar_url', null);
        // Gỡ lần nữa khi không còn ảnh vẫn thành công
        $this->deleteJson('/api/v1/me/avatar')->assertOk();

        $this->assertNull($account->refresh()->avatar);
        $this->assertSame([], Storage::disk('media')->allFiles());
    }

    // AC4: use case mà màn quản trị gọi để gỡ ảnh của Thiếu niên / ACHD.
    #[DataProvider('accountTypes')]
    public function test_ac4_removing_an_avatar_restores_the_default(string $type): void
    {
        Storage::disk('media')->put('public/avatars/bad.webp', 'x');
        $account = $this->account($type);
        $account->forceFill(['avatar' => 'public/avatars/bad.webp'])->save();

        app(RemoveAvatarUseCase::class)->execute(new RemoveAvatarCommand($account));

        $this->assertNull($account->refresh()->avatar_url);
        Storage::disk('media')->assertMissing('public/avatars/bad.webp');
    }

    private function account(string $type): User|Mentor
    {
        $attributes = [
            'full_name' => 'Trần Minh Anh',
            'email' => 'me@example.com',
            'password' => 'secret1234',
            'church_id' => 1,
            'birth_date' => '2000-01-01',
            'status' => AccountStatus::Active,
            'email_verified_at' => now(),
        ];

        return $type === 'youth' ? User::factory()->create($attributes) : Mentor::query()->create($attributes)->refresh();
    }
}
