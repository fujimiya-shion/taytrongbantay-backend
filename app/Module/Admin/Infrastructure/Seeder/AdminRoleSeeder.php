<?php

declare(strict_types=1);

namespace App\Module\Admin\Infrastructure\Seeder;

use BezhanSalleh\FilamentShield\Support\Utils;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Sinh permission của panel admin và tạo role quản trị. Role là dữ liệu: super_admin tạo / sửa / xoá role
 * và bật tắt quyền trong màn Roles (Shield). Seeder chỉ:
 *  - đồng bộ role super_admin (tên lấy từ config filament-shield) với TẤT CẢ permission của guard admin mỗi lần chạy
 *    (define_via_gate = false nên không có Gate::before bỏ qua kiểm tra);
 *  - tạo các role khởi tạo khi CHƯA có (admin: mọi permission trừ phân quyền — màn Roles và màn Tài khoản quản trị;
 *    dev_team: không permission nào).
 *    Đã có thì không đụng tới, kể cả permission mới sinh: super_admin tự cấp trong màn Roles.
 * Chạy lại nhiều lần vẫn an toàn.
 */
class AdminRoleSeeder extends Seeder
{
    /** Guard của panel Filament (FilamentAdminPanelProvider::authGuard). */
    private const GUARD = 'admin';

    /**
     * Subject của permission phân quyền trong Shield (`ViewAny:Role`, `Update:Admin`...): quản lý role và gán role
     * cho tài khoản quản trị. Role khởi tạo `admin` không nhận các permission này.
     */
    private const ACCESS_CONTROL_SUBJECTS = ['Role', 'Admin'];

    /**
     * Role khởi tạo => có nhận permission (trừ phân quyền) hay không. Chỉ dùng khi role chưa tồn tại.
     *
     * @var array<string, bool>
     */
    private const INITIAL_ROLES = [
        'admin' => true,
        'dev_team' => false,
    ];

    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        Artisan::call('shield:generate', [
            '--all' => true,
            '--option' => 'permissions',
            '--panel' => self::GUARD,
        ]);

        $permissions = Permission::query()->where('guard_name', self::GUARD)->get();

        Role::findOrCreate(Utils::getSuperAdminName(), self::GUARD)->syncPermissions($permissions);

        foreach (self::INITIAL_ROLES as $name => $withPermissions) {
            if (Role::query()->where('name', $name)->where('guard_name', self::GUARD)->exists()) {
                continue;
            }

            /** @var Role $role */
            $role = Role::create(['name' => $name, 'guard_name' => self::GUARD]);

            if ($withPermissions) {
                $role->givePermissionTo($permissions->reject(
                    fn (Permission $permission) => in_array(Str::afterLast($permission->name, ':'), self::ACCESS_CONTROL_SUBJECTS, true),
                ));
            }

            $this->command?->info("Created role [{$name}]");
        }

        $registrar->forgetCachedPermissions();
    }
}
