<?php

declare(strict_types=1);

namespace App\Module\Admin\Application\UseCase;

use App\Module\Admin\Application\Command\CreateAdminCommand;
use App\Module\Admin\Application\Output\CreateAdminOutput;
use App\Module\Admin\Domain\Exception\AdminEmailConflictException;
use App\Module\Admin\Domain\Exception\SuperAdminRoleRequiredException;
use App\Module\Admin\Domain\Model\Admin;
use App\Module\Admin\Domain\Port\Out\Persistence\AdminRepositoryInterface;
use App\Shared\Security\PasswordHasher;
use App\Shared\UseCase\UseCase;
use BezhanSalleh\FilamentShield\Support\Utils;
use Illuminate\Support\Facades\DB;

final class CreateAdminUseCase implements UseCase
{
    public function __construct(private readonly AdminRepositoryInterface $admins) {}

    public function execute(CreateAdminCommand $command): CreateAdminOutput
    {
        $actor = $this->admins->findById($command->actorId);
        $superAdmin = Utils::getSuperAdminName();

        if (in_array($superAdmin, $command->roles, true) && ! ($actor instanceof Admin && $actor->hasRole($superAdmin))) {
            throw new SuperAdminRoleRequiredException;
        }

        if ($this->admins->findByEmail($command->email) !== null) {
            throw new AdminEmailConflictException;
        }

        $admin = DB::transaction(function () use ($command): Admin {
            /** @var Admin $admin */
            $admin = $this->admins->create([
                'name' => $command->name,
                'email' => $command->email,
                'password' => PasswordHasher::hash($command->password),
            ]);
            $this->admins->syncRoles($admin, $command->roles);

            return $admin;
        });

        return new CreateAdminOutput($admin);
    }
}
