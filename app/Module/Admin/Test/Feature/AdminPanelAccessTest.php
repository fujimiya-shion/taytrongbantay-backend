<?php

declare(strict_types=1);

namespace App\Module\Admin\Test\Feature;

use App\Module\Admin\Domain\Model\Admin;
use App\Module\Admin\Infrastructure\Seeder\AdminRoleSeeder;
use App\Shared\Security\PasswordHasher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Ma trận màn hình của panel /admin theo role khởi tạo của AdminRoleSeeder (US-02.07 AC2, AC3).
 * Role là dữ liệu do super_admin chỉnh trong màn Roles; test này chỉ kiểm tra trạng thái sau khi seed.
 * Màn hình mới thêm vào panel thì thêm cột vào ma trận này.
 */
class AdminPanelAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: ?string, 1: array<string, int>}>
     */
    public static function roleMatrix(): array
    {
        return [
            // AC3: super_admin dùng được mọi chức năng.
            'super_admin' => ['super_admin', ['dashboard' => 200, 'roles' => 200, 'create_role' => 200]],
            // Gán vai trò / quyền chỉ super_admin làm.
            'admin' => ['admin', ['dashboard' => 200, 'roles' => 403, 'create_role' => 403]],
            // AC2: dev_team chỉ thấy màn hình được cấp (mặc định: Dashboard).
            'dev_team' => ['dev_team', ['dashboard' => 200, 'roles' => 403, 'create_role' => 403]],
            // Chưa gán role: không vào được panel.
            'no role' => [null, ['dashboard' => 403, 'roles' => 403, 'create_role' => 403]],
        ];
    }

    /**
     * @param  array<string, int>  $expected
     */
    #[DataProvider('roleMatrix')]
    public function test_admin_screens_follow_role_matrix(?string $role, array $expected): void
    {
        $this->seed(AdminRoleSeeder::class);
        $admin = $this->admin($role);

        $paths = [
            'dashboard' => '/'.config('admin.path'),
            'roles' => '/'.config('admin.path').'/shield/roles',
            'create_role' => '/'.config('admin.path').'/shield/roles/create',
        ];

        foreach ($expected as $screen => $status) {
            $this->actingAs($admin, 'admin')
                ->get($paths[$screen])
                ->assertStatus($status);
        }
    }

    public function test_dev_team_sees_a_screen_once_super_admin_grants_it(): void
    {
        $this->seed(AdminRoleSeeder::class);
        $admin = $this->admin('dev_team');
        $rolesPath = '/'.config('admin.path').'/shield/roles';

        $this->actingAs($admin, 'admin')->get($rolesPath)->assertForbidden();

        $admin->roles()->first()->givePermissionTo('ViewAny:Role');

        $this->actingAs($admin->refresh(), 'admin')->get($rolesPath)->assertOk();
    }

    public function test_role_created_in_roles_screen_grants_its_screens(): void
    {
        $this->seed(AdminRoleSeeder::class);
        Role::create(['name' => 'role_manager', 'guard_name' => 'admin'])->givePermissionTo(['ViewAny:Role', 'Create:Role']);
        $admin = $this->admin('role_manager');

        $this->actingAs($admin, 'admin')->get('/'.config('admin.path').'/shield/roles')->assertOk();
        $this->actingAs($admin, 'admin')->get('/'.config('admin.path').'/shield/roles/create')->assertOk();
    }

    public function test_navigation_groups_accounts_first_and_role_permission_last(): void
    {
        $this->seed(AdminRoleSeeder::class);

        $this->actingAs($this->admin('super_admin'), 'admin')
            ->get('/'.config('admin.path'))
            ->assertOk()
            ->assertSeeTextInOrder([
                __('admin::navigation.groups.accounts'),
                'Administrators',
                __('identity::pending_registrations.navigation_label'),
                __('admin::navigation.groups.access_control'),
                'Roles',
            ]);
    }

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get('/'.config('admin.path'))->assertRedirect('/'.config('admin.path').'/login');
    }

    private function admin(?string $role): Admin
    {
        $admin = Admin::query()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => PasswordHasher::hash('secret1234'),
        ]);

        if ($role !== null) {
            $admin->assignRole($role);
        }

        return $admin;
    }
}
