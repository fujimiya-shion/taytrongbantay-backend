<?php

declare(strict_types=1);

namespace App\Module\Identity\Test\Feature;

use App\Module\Admin\Domain\Model\Admin;
use App\Module\Admin\Infrastructure\Seeder\AdminRoleSeeder;
use App\Module\Identity\Domain\Enum\AccountStatus;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use App\Shared\Security\PasswordHasher;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Panel /mentor của ACHD và tách biệt với panel /admin theo loại tài khoản (US-02.09 #40, task #109).
 */
class MentorPanelAccessTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'secret1234';

    // AC1: ACHD Active đăng nhập được vào /mentor.
    public function test_ac1_active_mentor_signs_in_to_mentor_panel(): void
    {
        $mentor = $this->mentor(AccountStatus::Active);

        $this->signIn('mentor', $mentor->email)->assertHasNoFormErrors()->assertRedirect('/'.$this->mentorPath());

        $this->assertAuthenticatedAs($mentor, 'mentor');
        $this->assertGuest('admin');

        $this->actingAs($mentor, 'mentor')->get('/'.$this->mentorPath())->assertOk()->assertSee('Trần Thị Bình');
    }

    /**
     * @return array<string, array{0: AccountStatus}>
     */
    public static function inactiveStatuses(): array
    {
        return [
            'pending' => [AccountStatus::Pending],
            'rejected' => [AccountStatus::Rejected],
            'locked' => [AccountStatus::Locked],
        ];
    }

    // BR1: chỉ ACHD Active được vào /mentor, sai trạng thái thì báo như sai mật khẩu.
    #[DataProvider('inactiveStatuses')]
    public function test_inactive_mentor_cannot_sign_in_to_mentor_panel(AccountStatus $status): void
    {
        $mentor = $this->mentor($status);

        $this->signIn('mentor', $mentor->email)->assertHasFormErrors(['email']);

        $this->assertGuest('mentor');
    }

    #[DataProvider('inactiveStatuses')]
    public function test_inactive_mentor_session_is_refused_by_mentor_panel(AccountStatus $status): void
    {
        $this->actingAs($this->mentor($status), 'mentor')->get('/'.$this->mentorPath())->assertForbidden();
    }

    // Thiếu niên (bảng users) không có tài khoản trong provider mentors.
    public function test_youth_cannot_sign_in_to_mentor_panel(): void
    {
        $user = User::query()->create([
            'full_name' => 'Nguyễn Văn An',
            'email' => 'youth@example.com',
            'birth_date' => '2010-01-15',
            'status' => AccountStatus::Active,
            'password' => PasswordHasher::hash(self::PASSWORD),
        ]);

        $this->signIn('mentor', $user->email)->assertHasFormErrors(['email']);

        $this->assertGuest('mentor');
    }

    // BR3: admin không dùng /mentor.
    public function test_admin_cannot_sign_in_to_mentor_panel(): void
    {
        $this->seed(AdminRoleSeeder::class);
        $admin = $this->admin();

        $this->signIn('mentor', $admin->email)->assertHasFormErrors(['email']);
        $this->assertGuest('mentor');

        $this->actingAs($admin, 'admin')->get('/'.$this->mentorPath())->assertRedirect('/'.$this->mentorPath().'/login');
    }

    // AC2: ACHD Active mở /admin thì bị từ chối đăng nhập.
    public function test_ac2_active_mentor_cannot_sign_in_to_admin_panel(): void
    {
        $mentor = $this->mentor(AccountStatus::Active);

        $this->signIn('admin', $mentor->email)->assertHasFormErrors(['email']);
        $this->assertGuest('admin');

        // Phiên đăng nhập /mentor không mở được /admin.
        $this->actingAs($mentor, 'mentor')->get('/'.config('admin.path'))->assertRedirect('/'.config('admin.path').'/login');
    }

    // AC3: super_admin vẫn đăng nhập /admin như cũ, không vào được /mentor.
    public function test_ac3_super_admin_signs_in_to_admin_panel_as_before(): void
    {
        $this->seed(AdminRoleSeeder::class);
        $admin = $this->admin();

        $this->signIn('admin', $admin->email)->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertGuest('mentor');
        $this->actingAs($admin, 'admin')->get('/'.config('admin.path').'/shield/roles')->assertOk();
    }

    // Cùng một email có thể vừa là ACHD vừa là admin: mỗi panel tra đúng bảng của mình.
    public function test_same_email_signs_in_to_each_panel_with_its_own_account(): void
    {
        $this->seed(AdminRoleSeeder::class);
        $admin = $this->admin('shared@example.com');
        $mentor = $this->mentor(AccountStatus::Active, 'shared@example.com');

        $this->signIn('mentor', 'shared@example.com')->assertHasNoFormErrors();
        $this->assertAuthenticatedAs($mentor, 'mentor');

        $this->signIn('admin', 'shared@example.com')->assertHasNoFormErrors();
        $this->assertAuthenticatedAs($admin, 'admin');
    }

    public function test_guest_is_redirected_to_mentor_login(): void
    {
        $this->get('/'.$this->mentorPath())->assertRedirect('/'.$this->mentorPath().'/login');
        $this->get('/'.$this->mentorPath().'/login')->assertOk();
    }

    private function signIn(string $panel, string $email): mixed
    {
        Filament::setCurrentPanel($panel);

        return Livewire::test(Login::class)
            ->fillForm(['email' => $email, 'password' => self::PASSWORD])
            ->call('authenticate');
    }

    private function mentorPath(): string
    {
        return config('identity.mentor_panel.path');
    }

    private function mentor(AccountStatus $status, string $email = 'mentor@example.com'): Mentor
    {
        return Mentor::query()->create([
            'full_name' => 'Trần Thị Bình',
            'email' => $email,
            'church_other' => 'Hội thánh Tin Lành Bình Thạnh',
            'birth_date' => '1995-03-20',
            'status' => $status,
            'password' => PasswordHasher::hash(self::PASSWORD),
        ]);
    }

    private function admin(string $email = 'admin@example.com'): Admin
    {
        $admin = Admin::query()->create([
            'name' => 'Admin',
            'email' => $email,
            'password' => PasswordHasher::hash(self::PASSWORD),
        ]);
        $admin->assignRole('super_admin');

        return $admin;
    }
}
