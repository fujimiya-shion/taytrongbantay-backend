<?php

declare(strict_types=1);

namespace App\Module\Admin\Inbound\Filament\Resource\Page;

use App\Module\Admin\Application\Command\CreateAdminCommand;
use App\Module\Admin\Application\UseCase\CreateAdminUseCase;
use App\Module\Admin\Domain\Model\Admin;
use App\Module\Admin\Inbound\Filament\Resource\AdminResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageAdmins extends ManageRecords
{
    protected static string $resource = AdminResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->using(fn (array $data, CreateAction $action): Admin => AdminResource::guard(
                    $action,
                    fn () => app(CreateAdminUseCase::class)->execute(new CreateAdminCommand(
                        name: $data['name'],
                        email: $data['email'],
                        password: $data['password'],
                        roles: array_values($data['roles'] ?? []),
                        actorId: AdminResource::actorId(),
                    ))->admin,
                )),
        ];
    }
}
