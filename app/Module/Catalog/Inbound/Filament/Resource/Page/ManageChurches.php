<?php

declare(strict_types=1);

namespace App\Module\Catalog\Inbound\Filament\Resource\Page;

use App\Module\Admin\Inbound\Filament\Resource\AdminResource;
use App\Module\Catalog\Application\Command\CreateChurchCommand;
use App\Module\Catalog\Application\UseCase\CreateChurchUseCase;
use App\Module\Catalog\Domain\Model\Church;
use App\Module\Catalog\Inbound\Filament\Resource\ChurchResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageChurches extends ManageRecords
{
    protected static string $resource = ChurchResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->using(fn (array $data, CreateAction $action): Church => AdminResource::guard(
                    $action,
                    fn () => app(CreateChurchUseCase::class)->execute(new CreateChurchCommand(
                        name: $data['name'],
                        level: $data['level'],
                        parentId: $data['parent_id'] ?? null,
                        province: $data['province'],
                        ward: $data['ward'],
                    ))->church,
                )),
        ];
    }
}
