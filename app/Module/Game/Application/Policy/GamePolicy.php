<?php

declare(strict_types=1);

namespace App\Module\Game\Application\Policy;

use App\Module\Game\Domain\Model\Game;
use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Màn Game (/admin/games): theo permission Shield `<Ability>:Game`, super_admin cấp cho role trong màn Roles.
 * Danh mục cố định 4 game do seeder tạo nên không ai được thêm / xoá trên màn hình.
 */
class GamePolicy
{
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Game');
    }

    public function view(AuthUser $authUser, Game $game): bool
    {
        return $authUser->can('View:Game');
    }

    public function create(AuthUser $authUser): bool
    {
        return false;
    }

    public function update(AuthUser $authUser, Game $game): bool
    {
        return $authUser->can('Update:Game');
    }

    public function delete(AuthUser $authUser, Game $game): bool
    {
        return false;
    }
}
