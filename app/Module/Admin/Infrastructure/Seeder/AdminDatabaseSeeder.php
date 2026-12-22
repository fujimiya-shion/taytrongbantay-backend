<?php

declare(strict_types=1);

namespace App\Module\Admin\Infrastructure\Seeder;

use App\Module\Admin\Domain\Exception\EmailOrPasswordEmptyException;
use App\Module\Admin\Domain\Model\Admin;
use App\Module\Admin\Domain\Port\Out\Persistence\AdminRepositoryInterface;
use BezhanSalleh\FilamentShield\Support\Utils;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AdminDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $email = config('admin.account.email');
        $password = config('admin.account.password');

        if (! $email || ! $password) {
            throw new EmailOrPasswordEmptyException;
        }

        $this->command->info("Seeding super admin user: $email");

        $admin = app(AdminRepositoryInterface::class)->upsertByEmail($email, [
            'password' => $password,
            'name' => 'Administrator',
        ]);
        $this->command->info('Create super admin user successfully');

        $this->assignSuperAdminRole($admin);
    }

    /**
     * Làm thay `shield:generate` + `shield:super-admin`, để chỉ cần `db:seed` là đăng nhập được:
     * AdminRoleSeeder sinh permission + đồng bộ role super_admin (và tạo role khởi tạo nếu chưa có), rồi gán super_admin cho tài khoản.
     * Không có role thì Admin::canAccessPanel() trả false, Filament báo sai mật khẩu.
     * Chạy lại seeder nhiều lần vẫn an toàn.
     */
    private function assignSuperAdminRole(Admin $admin): void
    {
        $this->call(AdminRoleSeeder::class);

        $role = Role::findByName(Utils::getSuperAdminName(), 'admin');
        $admin->assignRole($role);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->command?->info("Assigned role [{$role->name}] with {$role->permissions()->count()} permissions to admin #{$admin->id}");
    }
}
