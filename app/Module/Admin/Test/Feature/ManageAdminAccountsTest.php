<?php

declare(strict_types=1);

namespace App\Module\Admin\Test\Feature;

use App\Module\Admin\Application\Command\CreateAdminCommand;
use App\Module\Admin\Application\Command\DeleteAdminCommand;
use App\Module\Admin\Application\Command\UpdateAdminCommand;
use App\Module\Admin\Application\UseCase\CreateAdminUseCase;
use App\Module\Admin\Application\UseCase\DeleteAdminUseCase;
use App\Module\Admin\Application\UseCase\UpdateAdminUseCase;
use App\Module\Admin\Domain\Exception\AdminEmailConflictException;
use App\Module\Admin\Domain\Exception\CannotDeleteOwnAccountException;
use App\Module\Admin\Domain\Exception\CannotRemoveOwnSuperAdminRoleException;
use App\Module\Admin\Domain\Exception\RoleExceedsOwnPermissionsException;
use App\Module\Admin\Domain\Exception\SuperAdminRoleRequiredException;
use App\Module\Admin\Domain\Model\Admin;
use App\Module\Admin\Inbound\Filament\Resource\Page\ManageAdmins;
use App\Module\Admin\Infrastructure\Seeder\AdminRoleSeeder;
use App\Shared\Security\PasswordHasher;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Màn Tài khoản quản trị (/admin/admins) và use case Create/Update/DeleteAdmin. */
class ManageAdminAccountsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AdminRoleSeeder::class);
        // Role có quyền quản lý tài khoản nhưng không phải super_admin (super_admin cấp trong màn Roles).
        Role::create(['name' => 'account_manager', 'guard_name' => 'admin'])
            ->givePermissionTo(['ViewAny:Admin', 'Create:Admin', 'Update:Admin', 'Delete:Admin']);
    }

    /**
     * @return array<string, array{0: string, 1: int}>
     */
    public static function screenAccess(): array
    {
        return [
            'super_admin' => ['super_admin', 200],
            'role granted in Roles screen' => ['account_manager', 200],
            // Role khởi tạo admin không có quyền phân quyền (Roles, Tài khoản quản trị).
            'admin' => ['admin', 403],
            'dev_team' => ['dev_team', 403],
        ];
    }

    #[DataProvider('screenAccess')]
    public function test_admin_accounts_screen_follows_permissions(string $role, int $status): void
    {
        $this->actingAs($this->admin('actor@example.com', [$role]), 'admin')
            ->get('/'.config('admin.path').'/admins')
            ->assertStatus($status);
    }

    public function test_super_admin_creates_account_with_roles_from_screen(): void
    {
        $this->loginFilament($this->admin('root@example.com', ['super_admin']));

        Livewire::test(ManageAdmins::class)
            ->callAction('create', data: [
                'name' => 'Dev One',
                'email' => 'dev@example.com',
                'password' => 'secret1234',
                'roles' => ['dev_team'],
            ])
            ->assertHasNoFormErrors();

        $created = Admin::query()->where('email', 'dev@example.com')->firstOrFail();
        $this->assertTrue($created->hasRole('dev_team'));
        $this->assertTrue(PasswordHasher::matches('secret1234', $created->password));
    }

    public function test_screen_edit_keeps_password_when_left_blank_and_replaces_roles(): void
    {
        $this->loginFilament($this->admin('root@example.com', ['super_admin']));
        $target = $this->admin('dev@example.com', ['dev_team']);
        $oldPassword = $target->password;

        Livewire::test(ManageAdmins::class)
            ->callAction(TestAction::make('edit')->table($target), data: [
                'name' => 'Renamed',
                'email' => 'dev@example.com',
                'password' => '',
                'roles' => ['admin'],
            ])
            ->assertHasNoFormErrors();

        $target->refresh();
        $this->assertSame('Renamed', $target->name);
        $this->assertSame($oldPassword, $target->password);
        $this->assertSame(['admin'], $target->getRoleNames()->all());
    }

    // US-02.14 AC4: Admin gỡ ảnh đại diện không phù hợp.
    public function test_ac4_screen_removes_avatar_of_another_admin(): void
    {
        Storage::fake('media', ['url' => 'https://cdn.example.com']);
        Storage::disk('media')->put('public/avatars/bad.webp', 'x');
        $this->loginFilament($this->admin('manager@example.com', ['account_manager']));
        $target = $this->admin('dev@example.com', ['dev_team']);
        $target->update(['avatar' => 'public/avatars/bad.webp']);

        Livewire::test(ManageAdmins::class)
            ->assertSee('https://cdn.example.com/public/avatars/bad.webp')
            ->callAction(TestAction::make('removeAvatar')->table($target))
            ->assertNotified(__('identity::avatar.removed'))
            ->assertActionHidden(TestAction::make('removeAvatar')->table($target));

        $this->assertNull($target->refresh()->avatar);
        Storage::disk('media')->assertMissing('public/avatars/bad.webp');
    }

    public function test_only_super_admin_removes_avatar_of_super_admin(): void
    {
        Storage::fake('media', ['url' => 'https://cdn.example.com']);
        $this->loginFilament($this->admin('manager@example.com', ['account_manager']));
        $root = $this->admin('root@example.com', ['super_admin']);
        $root->update(['avatar' => 'public/avatars/root.webp']);

        Livewire::test(ManageAdmins::class)->callAction(TestAction::make('removeAvatar')->table($root));

        $this->assertSame('public/avatars/root.webp', $root->refresh()->avatar);
    }

    public function test_screen_shows_business_error_and_keeps_record(): void
    {
        $actor = $this->admin('manager@example.com', ['account_manager']);
        $this->loginFilament($actor);
        $root = $this->admin('root@example.com', ['super_admin']);

        Livewire::test(ManageAdmins::class)
            ->callAction(TestAction::make('delete')->table($root))
            ->assertNotified(__('Only a super admin can manage super admin accounts or the super admin role'));

        $this->assertNotSoftDeleted($root);
    }

    public function test_only_super_admin_can_grant_super_admin_role(): void
    {
        $manager = $this->admin('manager@example.com', ['account_manager']);

        $this->expectException(SuperAdminRoleRequiredException::class);

        $this->create($manager, 'new@example.com', ['super_admin']);
    }

    public function test_non_super_admin_cannot_edit_super_admin_account(): void
    {
        $manager = $this->admin('manager@example.com', ['account_manager']);
        $root = $this->admin('root@example.com', ['super_admin']);

        $this->expectException(SuperAdminRoleRequiredException::class);

        // Đổi mật khẩu của super_admin = chiếm tài khoản.
        $this->update($manager, $root, roles: ['super_admin'], password: 'hijacked1234');
    }

    public function test_super_admin_cannot_remove_own_super_admin_role(): void
    {
        $root = $this->admin('root@example.com', ['super_admin']);

        $this->expectException(CannotRemoveOwnSuperAdminRoleException::class);

        $this->update($root, $root, roles: ['admin']);
    }

    public function test_super_admin_can_revoke_super_admin_from_another_account(): void
    {
        $root = $this->admin('root@example.com', ['super_admin']);
        $other = $this->admin('other@example.com', ['super_admin']);

        $this->update($root, $other, roles: ['dev_team']);

        $this->assertSame(['dev_team'], $other->refresh()->getRoleNames()->all());
    }

    public function test_non_super_admin_cannot_create_account_with_role_stronger_than_own(): void
    {
        $manager = $this->admin('manager@example.com', ['account_manager']);

        $this->expectException(RoleExceedsOwnPermissionsException::class);

        // Role khởi tạo `admin` có các permission mà account_manager không có.
        $this->create($manager, 'new@example.com', ['admin']);
    }

    public function test_non_super_admin_cannot_give_themselves_a_stronger_role(): void
    {
        $manager = $this->admin('manager@example.com', ['account_manager']);

        try {
            $this->update($manager, $manager, roles: ['account_manager', 'admin']);
            $this->fail('Expected RoleExceedsOwnPermissionsException');
        } catch (RoleExceedsOwnPermissionsException) {
            $this->assertSame(['account_manager'], $manager->refresh()->getRoleNames()->all());
        }
    }

    public function test_non_super_admin_can_grant_role_within_own_permissions(): void
    {
        $manager = $this->admin('manager@example.com', ['account_manager']);
        Role::create(['name' => 'account_viewer', 'guard_name' => 'admin'])->givePermissionTo('ViewAny:Admin');

        $admin = $this->create($manager, 'viewer@example.com', ['account_viewer', 'dev_team']);

        $this->assertEqualsCanonicalizing(['account_viewer', 'dev_team'], $admin->getRoleNames()->all());
    }

    public function test_non_super_admin_may_keep_existing_stronger_role_of_account(): void
    {
        $manager = $this->admin('manager@example.com', ['account_manager']);
        $other = $this->admin('other@example.com', ['admin']);

        // Chỉ role thêm mới mới bị xét: giữ nguyên role `admin` sẵn có thì vẫn sửa được.
        $this->update($manager, $other, roles: ['admin', 'dev_team']);

        $this->assertEqualsCanonicalizing(['admin', 'dev_team'], $other->refresh()->getRoleNames()->all());
    }

    public function test_email_must_be_unique_among_active_administrators(): void
    {
        $root = $this->admin('root@example.com', ['super_admin']);
        $this->admin('taken@example.com', ['dev_team']);

        $this->expectException(AdminEmailConflictException::class);

        $this->create($root, 'taken@example.com', ['dev_team']);
    }

    public function test_email_of_deleted_administrator_can_be_reused(): void
    {
        $root = $this->admin('root@example.com', ['super_admin']);
        $this->admin('old@example.com', ['dev_team'])->delete();

        $admin = $this->create($root, 'old@example.com', ['dev_team']);

        $this->assertSame('old@example.com', $admin->email);
    }

    public function test_cannot_delete_own_account(): void
    {
        $root = $this->admin('root@example.com', ['super_admin']);

        $this->expectException(CannotDeleteOwnAccountException::class);

        app(DeleteAdminUseCase::class)->execute(new DeleteAdminCommand((int) $root->id, (int) $root->id));
    }

    public function test_delete_soft_deletes_account(): void
    {
        $manager = $this->admin('manager@example.com', ['account_manager']);
        $dev = $this->admin('dev@example.com', ['dev_team']);

        app(DeleteAdminUseCase::class)->execute(new DeleteAdminCommand((int) $dev->id, (int) $manager->id));

        $this->assertSoftDeleted($dev);
    }

    /**
     * @param  list<string>  $roles
     */
    private function create(Admin $actor, string $email, array $roles): Admin
    {
        return app(CreateAdminUseCase::class)->execute(new CreateAdminCommand(
            name: 'New Admin',
            email: $email,
            password: 'secret1234',
            roles: $roles,
            actorId: (int) $actor->id,
        ))->admin;
    }

    /**
     * @param  list<string>  $roles
     */
    private function update(Admin $actor, Admin $target, array $roles, ?string $password = null): Admin
    {
        return app(UpdateAdminUseCase::class)->execute(new UpdateAdminCommand(
            id: (int) $target->id,
            name: $target->name,
            email: $target->email,
            password: $password,
            roles: $roles,
            actorId: (int) $actor->id,
        ))->admin;
    }

    /**
     * @param  list<string>  $roles
     */
    private function admin(string $email, array $roles): Admin
    {
        $admin = Admin::query()->create([
            'name' => 'Admin',
            'email' => $email,
            'password' => PasswordHasher::hash('secret1234'),
        ]);
        $admin->assignRole($roles);

        return $admin;
    }

    private function loginFilament(Admin $admin): void
    {
        $this->actingAs($admin, 'admin');
        Filament::setCurrentPanel('admin');
    }
}
