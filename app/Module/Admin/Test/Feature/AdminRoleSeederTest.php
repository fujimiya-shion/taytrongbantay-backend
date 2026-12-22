<?php

declare(strict_types=1);

namespace App\Module\Admin\Test\Feature;

use App\Module\Admin\Infrastructure\Seeder\AdminRoleSeeder;
use BezhanSalleh\FilamentShield\Support\Utils;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AdminRoleSeederTest extends TestCase
{
    use RefreshDatabase;

    private const GUARD = 'admin';

    public function test_seeder_creates_super_admin_and_initial_roles_on_admin_guard(): void
    {
        $this->seed(AdminRoleSeeder::class);

        foreach ([Utils::getSuperAdminName(), 'admin', 'dev_team'] as $role) {
            $this->assertDatabaseHas('roles', ['name' => $role, 'guard_name' => self::GUARD]);
        }
    }

    public function test_super_admin_gets_every_permission_and_initial_admin_every_permission_except_access_control(): void
    {
        $this->permission('Update:QuestionSet');

        $this->seed(AdminRoleSeeder::class);

        $all = Permission::query()->where('guard_name', self::GUARD)->pluck('name')->sort()->values();
        $this->assertContains('Update:Role', $all);
        $this->assertContains('Update:Admin', $all);
        $this->assertEquals($all, $this->permissionsOf(Utils::getSuperAdminName()));
        $this->assertEquals(
            $all->reject(fn (string $name) => str_ends_with($name, ':Role') || str_ends_with($name, ':Admin'))->values(),
            $this->permissionsOf('admin'),
        );
        $this->assertEmpty($this->permissionsOf('dev_team'));
    }

    public function test_seeder_is_idempotent(): void
    {
        $this->seed(AdminRoleSeeder::class);
        $roles = Role::query()->count();
        $permissions = Permission::query()->count();
        $admin = $this->permissionsOf('admin');

        $this->seed(AdminRoleSeeder::class);

        $this->assertSame($roles, Role::query()->count());
        $this->assertSame($permissions, Permission::query()->count());
        $this->assertEquals($admin, $this->permissionsOf('admin'));
    }

    public function test_reseeding_leaves_roles_managed_in_roles_screen_untouched(): void
    {
        $this->permission('Update:QuestionSet');
        $this->seed(AdminRoleSeeder::class);

        // super_admin chỉnh role trong màn Roles.
        $this->role('admin')->revokePermissionTo('Update:QuestionSet');
        $this->role('dev_team')->givePermissionTo('Update:QuestionSet');
        Role::create(['name' => 'content_editor', 'guard_name' => self::GUARD])->givePermissionTo('Update:QuestionSet');
        // Permission mới sinh ở lần seed sau (vd resource mới).
        $this->permission('Delete:QuestionSet');

        $this->seed(AdminRoleSeeder::class);

        $this->assertEquals(collect(), $this->permissionsOf('admin')->intersect(['Update:QuestionSet', 'Delete:QuestionSet'])->values());
        $this->assertEquals(collect(['Update:QuestionSet']), $this->permissionsOf('dev_team'));
        $this->assertEquals(collect(['Update:QuestionSet']), $this->permissionsOf('content_editor'));
        $this->assertContains('Delete:QuestionSet', $this->permissionsOf(Utils::getSuperAdminName()));
    }

    private function permission(string $name): void
    {
        Permission::findOrCreate($name, self::GUARD);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function role(string $name): Role
    {
        return Role::findByName($name, self::GUARD);
    }

    /**
     * @return Collection<int, string>
     */
    private function permissionsOf(string $role): Collection
    {
        return $this->role($role)->permissions()->pluck('name')->sort()->values();
    }
}
