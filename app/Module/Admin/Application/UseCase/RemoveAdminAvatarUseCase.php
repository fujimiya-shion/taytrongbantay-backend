<?php

declare(strict_types=1);

namespace App\Module\Admin\Application\UseCase;

use App\Module\Admin\Application\Command\RemoveAdminAvatarCommand;
use App\Module\Admin\Domain\Exception\SuperAdminRoleRequiredException;
use App\Module\Admin\Domain\Model\Admin;
use App\Module\Admin\Domain\Port\Out\Persistence\AdminRepositoryInterface;
use App\Module\Identity\Application\Command\RemoveAvatarCommand;
use App\Module\Identity\Application\UseCase\RemoveAvatarUseCase;
use App\Shared\Output\VoidOutput;
use App\Shared\UseCase\UseCase;
use BezhanSalleh\FilamentShield\Support\Utils;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Gỡ ảnh đại diện của một tài khoản quản trị. Như khi sửa tài khoản: chỉ super_admin đụng được vào super_admin.
 */
final class RemoveAdminAvatarUseCase implements UseCase
{
    public function __construct(
        private readonly AdminRepositoryInterface $admins,
        private readonly RemoveAvatarUseCase $removeAvatar,
    ) {}

    public function execute(RemoveAdminAvatarCommand $command): VoidOutput
    {
        $admin = $this->admins->findById($command->id);
        if (! $admin instanceof Admin) {
            throw (new ModelNotFoundException)->setModel(Admin::class, [$command->id]);
        }

        $superAdmin = Utils::getSuperAdminName();
        $actor = $this->admins->findById($command->actorId);

        if ($admin->hasRole($superAdmin) && ! ($actor instanceof Admin && $actor->hasRole($superAdmin))) {
            throw new SuperAdminRoleRequiredException;
        }

        $this->removeAvatar->execute(new RemoveAvatarCommand($admin));

        return new VoidOutput;
    }
}
