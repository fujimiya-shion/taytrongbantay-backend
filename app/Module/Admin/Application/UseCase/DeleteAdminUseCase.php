<?php

declare(strict_types=1);

namespace App\Module\Admin\Application\UseCase;

use App\Module\Admin\Application\Command\DeleteAdminCommand;
use App\Module\Admin\Domain\Exception\CannotDeleteOwnAccountException;
use App\Module\Admin\Domain\Exception\SuperAdminRoleRequiredException;
use App\Module\Admin\Domain\Model\Admin;
use App\Module\Admin\Domain\Port\Out\Persistence\AdminRepositoryInterface;
use App\Shared\Output\VoidOutput;
use App\Shared\UseCase\UseCase;
use BezhanSalleh\FilamentShield\Support\Utils;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** Xoá mềm tài khoản quản trị (Admin dùng SoftDeletes). */
final class DeleteAdminUseCase implements UseCase
{
    public function __construct(private readonly AdminRepositoryInterface $admins) {}

    public function execute(DeleteAdminCommand $command): VoidOutput
    {
        if ($command->id === $command->actorId) {
            throw new CannotDeleteOwnAccountException;
        }

        $admin = $this->admins->findById($command->id);
        if (! $admin instanceof Admin) {
            throw (new ModelNotFoundException)->setModel(Admin::class, [$command->id]);
        }

        $superAdmin = Utils::getSuperAdminName();
        if ($admin->hasRole($superAdmin)) {
            $actor = $this->admins->findById($command->actorId);
            if (! ($actor instanceof Admin && $actor->hasRole($superAdmin))) {
                throw new SuperAdminRoleRequiredException;
            }
        }

        $this->admins->delete($command->id);

        return new VoidOutput;
    }
}
