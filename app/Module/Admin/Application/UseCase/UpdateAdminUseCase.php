<?php

declare(strict_types=1);

namespace App\Module\Admin\Application\UseCase;

use App\Module\Admin\Application\Command\UpdateAdminCommand;
use App\Module\Admin\Application\Output\UpdateAdminOutput;
use App\Module\Admin\Domain\Exception\AdminEmailConflictException;
use App\Module\Admin\Domain\Exception\CannotRemoveOwnSuperAdminRoleException;
use App\Module\Admin\Domain\Exception\SuperAdminRoleRequiredException;
use App\Module\Admin\Domain\Model\Admin;
use App\Module\Admin\Domain\Port\Out\Persistence\AdminRepositoryInterface;
use App\Shared\Security\PasswordHasher;
use App\Shared\UseCase\UseCase;
use BezhanSalleh\FilamentShield\Support\Utils;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

final class UpdateAdminUseCase implements UseCase
{
    public function __construct(private readonly AdminRepositoryInterface $admins) {}

    public function execute(UpdateAdminCommand $command): UpdateAdminOutput
    {
        $admin = $this->admins->findById($command->id);
        if (! $admin instanceof Admin) {
            throw (new ModelNotFoundException)->setModel(Admin::class, [$command->id]);
        }

        $superAdmin = Utils::getSuperAdminName();
        $hadSuperAdmin = $admin->hasRole($superAdmin);
        $getsSuperAdmin = in_array($superAdmin, $command->roles, true);

        // Tài khoản super_admin (hoặc sắp thành super_admin) chỉ super_admin được sửa: chặn tự nâng quyền
        // và chặn người khác đổi email / mật khẩu để chiếm tài khoản super_admin.
        if ($hadSuperAdmin || $getsSuperAdmin) {
            $actor = $this->admins->findById($command->actorId);
            if (! ($actor instanceof Admin && $actor->hasRole($superAdmin))) {
                throw new SuperAdminRoleRequiredException;
            }
            if ($admin->is($actor) && ! $getsSuperAdmin) {
                throw new CannotRemoveOwnSuperAdminRoleException;
            }
        }

        $sameEmail = $this->admins->findByEmail($command->email);
        if ($sameEmail !== null && ! $sameEmail->is($admin)) {
            throw new AdminEmailConflictException;
        }

        $attributes = ['name' => $command->name, 'email' => $command->email];
        if ($command->password !== null) {
            $attributes['password'] = PasswordHasher::hash($command->password);
        }

        $admin = DB::transaction(function () use ($admin, $attributes, $command): Admin {
            /** @var Admin $updated */
            $updated = $this->admins->update((int) $admin->getKey(), $attributes);
            $this->admins->syncRoles($updated, $command->roles);

            return $updated;
        });

        return new UpdateAdminOutput($admin);
    }
}
