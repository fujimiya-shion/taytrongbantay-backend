<?php

declare(strict_types=1);

namespace App\Module\Admin\Application\Policy;

use App\Module\Admin\Domain\Model\Admin;
use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Màn Tài khoản quản trị: theo permission Shield `<Ability>:Admin`, super_admin cấp cho role trong màn Roles.
 * Luật nghiệp vụ (tài khoản super_admin, tự xoá mình...) nằm trong use case.
 */
class AdminPolicy
{
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Admin');
    }

    public function view(AuthUser $authUser, Admin $admin): bool
    {
        return $authUser->can('View:Admin');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Admin');
    }

    public function update(AuthUser $authUser, Admin $admin): bool
    {
        return $authUser->can('Update:Admin');
    }

    public function delete(AuthUser $authUser, Admin $admin): bool
    {
        return $authUser->can('Delete:Admin');
    }
}
