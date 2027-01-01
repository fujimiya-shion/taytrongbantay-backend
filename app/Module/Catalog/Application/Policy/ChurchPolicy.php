<?php

declare(strict_types=1);

namespace App\Module\Catalog\Application\Policy;

use App\Module\Catalog\Domain\Model\Church;
use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Màn Hội thánh: theo permission Shield `<Ability>:Church`. Ẩn / hiện dùng quyền Update.
 * Không có delete: Hội thánh chỉ ẩn, không xoá.
 */
class ChurchPolicy
{
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Church');
    }

    public function view(AuthUser $authUser, Church $church): bool
    {
        return $authUser->can('View:Church');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Church');
    }

    public function update(AuthUser $authUser, Church $church): bool
    {
        return $authUser->can('Update:Church');
    }
}
