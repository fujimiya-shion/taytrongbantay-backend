<?php

declare(strict_types=1);

namespace App\Module\Identity\Test\Feature;

use App\Module\Admin\Domain\Model\Admin;
use App\Module\Admin\Infrastructure\Seeder\AdminRoleSeeder;
use App\Module\Identity\Domain\Enum\AccountStatus;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Inbound\Filament\Page\AccountAvatar;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Trang ảnh đại diện dùng chung cho /admin và /mentor (US-02.14 #212, task #214). */
class AccountAvatarPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('media', ['url' => 'https://cdn.example.com']);
        $this->seed(AdminRoleSeeder::class);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function panels(): array
    {
        return ['admin' => ['admin'], 'mentor' => ['mentor']];
    }

    #[DataProvider('panels')]
    public function test_ac3_user_menu_shows_the_avatar(string $panel): void
    {
        $account = $this->signIn($panel);
        $account->forceFill(['avatar' => 'public/avatars/me.webp'])->save();

        $this->get(Filament::getPanel($panel)->getUrl())
            ->assertOk()
            ->assertSee('https://cdn.example.com/public/avatars/me.webp');
        $this->get(Filament::getPanel($panel)->getProfileUrl())->assertOk();
    }

    #[DataProvider('panels')]
    public function test_account_uploads_then_removes_own_avatar(string $panel): void
    {
        $account = $this->signIn($panel);

        Livewire::test(AccountAvatar::class)
            ->assertActionHidden('removeAvatar')
            ->fillForm(['avatar' => UploadedFile::fake()->image('me.png', 500, 400)])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertRedirect(Filament::getProfileUrl());

        $path = $account->refresh()->avatar;
        $this->assertNotNull($path);
        Storage::disk('media')->assertExists($path);

        Livewire::test(AccountAvatar::class)->callAction('removeAvatar');

        $this->assertNull($account->refresh()->avatar);
        Storage::disk('media')->assertMissing($path);
    }

    public function test_ac2_invalid_file_shows_a_form_error(): void
    {
        $mentor = $this->signIn('mentor');

        foreach ([
            UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
            UploadedFile::fake()->image('big.png')->size(5120),
        ] as $file) {
            Livewire::test(AccountAvatar::class)
                ->fillForm(['avatar' => $file])
                ->call('save')
                ->assertHasFormErrors(['avatar']);
        }

        $this->assertNull($mentor->refresh()->avatar);
    }

    private function signIn(string $panel): Admin|Mentor
    {
        if ($panel === 'admin') {
            $account = Admin::query()->create(['name' => 'Root', 'email' => 'root@example.com', 'password' => 'secret1234']);
            $account->assignRole('super_admin');
        } else {
            $account = Mentor::query()->create([
                'full_name' => 'Trần Thị Bình',
                'email' => 'mentor@example.com',
                'password' => 'secret1234',
                'church_id' => 1,
                'birth_date' => '1990-01-01',
                'status' => AccountStatus::Active,
            ]);
        }

        Filament::setCurrentPanel($panel);
        $this->actingAs($account, $panel);

        return $account;
    }
}
