<?php

declare(strict_types=1);

namespace App\Module\Identity\Test\Feature;

use App\Module\Admin\Domain\Model\Admin;
use App\Module\Identity\Domain\Enum\AccountStatus;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use App\Module\Identity\Inbound\Filament\Page\PendingRegistrations;
use App\Module\Identity\Infrastructure\Notification\RegistrationApprovedNotification;
use App\Module\Identity\Infrastructure\Notification\RegistrationRejectedNotification;
use App\Shared\Security\PasswordHasher;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use BezhanSalleh\FilamentShield\Support\Utils;
use Filament\Facades\Filament;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Màn "Đăng ký chờ duyệt" trong panel Admin (#101).
 */
class PendingRegistrationsPageTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        Filament::setCurrentPanel('admin');

        $this->admin = $this->adminWithPagePermission();
        $this->actingAs($this->admin, 'admin');
    }

    public function test_lists_pending_youth_and_mentors_only(): void
    {
        $youth = $this->pendingUser();
        $mentor = $this->pendingMentor();
        $this->pendingUser(['email' => 'active@example.com', 'status' => AccountStatus::Active]);
        $this->pendingMentor(['email' => 'rejected@example.com', 'status' => AccountStatus::Rejected]);

        Livewire::test(PendingRegistrations::class)
            ->assertOk()
            ->assertCanSeeTableRecords(['youth-'.$youth->id, 'mentor-'.$mentor->id])
            ->assertCountTableRecords(2)
            ->assertSee('Nguyễn Văn An')
            ->assertSee('Trần Thị Bình');
    }

    public function test_filters_by_type_church_and_registration_date(): void
    {
        $youth = $this->pendingUser(['created_at' => Carbon::parse('2026-12-01 09:00')]);
        $mentor = $this->pendingMentor(['created_at' => Carbon::parse('2026-12-10 09:00')]);

        Livewire::test(PendingRegistrations::class)
            ->filterTable('account_type', 'mentor')
            ->assertCanSeeTableRecords(['mentor-'.$mentor->id])
            ->assertCanNotSeeTableRecords(['youth-'.$youth->id]);

        Livewire::test(PendingRegistrations::class)
            ->filterTable('church', ['church' => 'bình thạnh'])
            ->assertCanSeeTableRecords(['mentor-'.$mentor->id])
            ->assertCountTableRecords(1);

        Livewire::test(PendingRegistrations::class)
            ->filterTable('church', ['church' => '12'])
            ->assertCanSeeTableRecords(['youth-'.$youth->id])
            ->assertCountTableRecords(1);

        Livewire::test(PendingRegistrations::class)
            ->filterTable('created_at', ['created_from' => '2026-12-05', 'created_until' => null])
            ->assertCanSeeTableRecords(['mentor-'.$mentor->id])
            ->assertCountTableRecords(1);
    }

    public function test_searches_name_or_email_and_sorts_oldest_first_by_default(): void
    {
        $youth = $this->pendingUser(['created_at' => Carbon::parse('2026-12-01 09:00')]);
        $mentor = $this->pendingMentor(['created_at' => Carbon::parse('2026-12-10 09:00')]);

        Livewire::test(PendingRegistrations::class)
            ->assertCanSeeTableRecords(['youth-'.$youth->id, 'mentor-'.$mentor->id], inOrder: true);

        Livewire::test(PendingRegistrations::class)
            ->sortTable('created_at', 'desc')
            ->assertCanSeeTableRecords(['mentor-'.$mentor->id, 'youth-'.$youth->id], inOrder: true);

        Livewire::test(PendingRegistrations::class)
            ->searchTable('MENTOR@example')
            ->assertCanSeeTableRecords(['mentor-'.$mentor->id])
            ->assertCountTableRecords(1);

        Livewire::test(PendingRegistrations::class)
            ->searchTable('văn an')
            ->assertCanSeeTableRecords(['youth-'.$youth->id])
            ->assertCountTableRecords(1);
    }

    public function test_approve_keeps_the_registered_type(): void
    {
        $youth = $this->pendingUser();

        Livewire::test(PendingRegistrations::class)
            ->assertCanSeeTableRecords(['youth-'.$youth->id])
            ->callTableAction('approve', 'youth-'.$youth->id, data: ['approve_as' => 'youth', 'parental_consent' => true])
            ->assertHasNoTableActionErrors()
            ->assertNotified()
            // Bảng tải lại qua use case: dòng vừa duyệt không còn.
            ->assertCanNotSeeTableRecords(['youth-'.$youth->id]);

        $this->assertDatabaseHas('users', [
            'id' => $youth->id,
            'status' => AccountStatus::Active->value,
            'reviewed_by' => $this->admin->id,
        ]);
        Notification::assertSentTo($youth->fresh(), RegistrationApprovedNotification::class);
    }

    // #41 AC1: thiếu đồng ý của phụ huynh thì không duyệt được và hiện lý do.
    public function test_ac1_approving_a_minor_without_parental_consent_shows_the_reason(): void
    {
        $youth = $this->pendingUser(['birth_date' => now()->subYears(12)]);

        Livewire::test(PendingRegistrations::class)
            ->callTableAction('approve', 'youth-'.$youth->id, data: ['approve_as' => 'youth', 'parental_consent' => false])
            ->assertNotified(
                FilamentNotification::make()
                    ->danger()
                    ->title(__('identity::pending_registrations.actions.failed'))
                    ->body(__('identity::registration_review.errors.parental_consent_required', ['age' => 18])),
            );

        $this->assertSame(AccountStatus::Pending, $youth->refresh()->status);
        Notification::assertNothingSent();
    }

    public function test_parental_consent_is_only_asked_for_minors_approved_as_youth(): void
    {
        $minor = $this->pendingUser(['birth_date' => now()->subYears(12)]);
        $adult = $this->pendingUser(['email' => 'adult@example.com', 'birth_date' => now()->subYears(20)]);

        Livewire::test(PendingRegistrations::class)
            ->mountTableAction('approve', 'youth-'.$minor->id)
            ->assertFormFieldVisible('parental_consent')
            ->setTableActionData(['approve_as' => 'mentor'])
            ->assertFormFieldHidden('parental_consent');

        Livewire::test(PendingRegistrations::class)
            ->mountTableAction('approve', 'youth-'.$adult->id)
            ->assertFormFieldHidden('parental_consent')
            ->callMountedTableAction();

        $this->assertSame(AccountStatus::Active, $adult->refresh()->status);
    }

    public function test_approving_a_minor_with_parental_consent_records_the_admin(): void
    {
        $youth = $this->pendingUser(['birth_date' => now()->subYears(12)]);

        Livewire::test(PendingRegistrations::class)
            ->callTableAction('approve', 'youth-'.$youth->id, data: ['approve_as' => 'youth', 'parental_consent' => true]);

        $youth->refresh();
        $this->assertSame(AccountStatus::Active, $youth->status);
        $this->assertNotNull($youth->parental_consent_at);
        $this->assertSame('admin', $youth->parental_consent_by_type);
        $this->assertSame($this->admin->id, $youth->parental_consent_by_id);
    }

    public function test_approve_can_change_youth_to_mentor(): void
    {
        $youth = $this->pendingUser();

        Livewire::test(PendingRegistrations::class)
            ->callTableAction('approve', 'youth-'.$youth->id, data: ['approve_as' => 'mentor'])
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('users', ['id' => $youth->id]);
        $this->assertDatabaseHas('mentors', [
            'email' => 'youth@example.com',
            'status' => AccountStatus::Active->value,
            'reviewed_by' => $this->admin->id,
        ]);
    }

    public function test_reject_requires_a_reason_and_stores_it(): void
    {
        $mentor = $this->pendingMentor();
        $key = 'mentor-'.$mentor->id;

        Livewire::test(PendingRegistrations::class)
            ->callTableAction('reject', $key, data: ['reason' => ''])
            ->assertHasTableActionErrors(['reason' => 'required']);

        $this->assertDatabaseHas('mentors', ['id' => $mentor->id, 'status' => AccountStatus::Pending->value]);

        Livewire::test(PendingRegistrations::class)
            ->callTableAction('reject', $key, data: ['reason' => 'Không tìm thấy Hội thánh'])
            ->assertHasNoTableActionErrors()
            ->assertCanNotSeeTableRecords([$key]);

        $this->assertDatabaseHas('mentors', [
            'id' => $mentor->id,
            'status' => AccountStatus::Rejected->value,
            'rejection_reason' => 'Không tìm thấy Hội thánh',
            'reviewed_by' => $this->admin->id,
        ]);
        Notification::assertSentTo($mentor->fresh(), RegistrationRejectedNotification::class);
    }

    public function test_business_error_is_shown_as_a_notification(): void
    {
        $youth = $this->pendingUser();
        // Đã có ACHD dùng email này: đổi Thiếu niên → ACHD bị từ chối (#194), tài khoản vẫn chờ duyệt.
        $this->pendingMentor(['email' => 'youth@example.com', 'status' => AccountStatus::Active]);

        Livewire::test(PendingRegistrations::class)
            ->callTableAction('approve', 'youth-'.$youth->id, data: ['approve_as' => 'mentor'])
            ->assertNotified(__('identity::pending_registrations.actions.failed'));

        $this->assertDatabaseHas('users', ['id' => $youth->id, 'status' => AccountStatus::Pending->value]);
    }

    public function test_navigation_badge_counts_pending_registrations(): void
    {
        $this->assertNull(PendingRegistrations::getNavigationBadge());

        $this->pendingUser();
        $this->pendingMentor();

        $this->assertSame('2', PendingRegistrations::getNavigationBadge());
    }

    public function test_admin_without_the_page_permission_cannot_open_it(): void
    {
        $other = Admin::query()->create([
            'name' => 'Viewer',
            'email' => 'viewer@example.com',
            'password' => 'secret1234',
        ]);
        $other->assignRole(Role::findOrCreate('panel_user', 'admin'));

        $this->actingAs($other, 'admin');

        $this->assertFalse(PendingRegistrations::canAccess());
        $this->get(PendingRegistrations::getUrl())->assertForbidden();
    }

    private function adminWithPagePermission(): Admin
    {
        $page = FilamentShield::getPages()[PendingRegistrations::class] ?? null;
        $this->assertNotNull($page, 'Shield phải nhận ra page PendingRegistrations');

        $permission = Permission::findOrCreate((string) array_key_first($page['permissions']), 'admin');
        $role = Role::findOrCreate(Utils::getSuperAdminName(), 'admin');
        $role->givePermissionTo($permission);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $admin = Admin::query()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'secret1234',
        ]);
        $admin->assignRole($role);

        return $admin;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function pendingUser(array $overrides = []): User
    {
        return User::factory()->create([
            'name' => 'Nguyễn Văn An',
            'full_name' => 'Nguyễn Văn An',
            'email' => 'youth@example.com',
            'church_id' => 12,
            'birth_date' => '2010-05-15',
            'status' => AccountStatus::Pending,
            'email_verified_at' => null,
            'password' => PasswordHasher::hash('secret1234'),
            ...$overrides,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function pendingMentor(array $overrides = []): Mentor
    {
        $mentor = Mentor::query()->create([
            'full_name' => 'Trần Thị Bình',
            'email' => 'mentor@example.com',
            'church_other' => 'Hội thánh Tin Lành Bình Thạnh',
            'birth_date' => '1995-03-20',
            'status' => AccountStatus::Pending,
            'password' => PasswordHasher::hash('secret1234'),
            ...$overrides,
        ]);

        if (isset($overrides['created_at'])) {
            $mentor->forceFill(['created_at' => $overrides['created_at']])->saveQuietly();
        }

        return $mentor;
    }
}
