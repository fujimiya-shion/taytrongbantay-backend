<?php

declare(strict_types=1);

namespace App\Module\Game\Inbound\Filament\Resource\Page;

use App\Module\Game\Inbound\Filament\Resource\GameResource;
use Filament\Resources\Pages\ManageRecords;

class ManageGames extends ManageRecords
{
    protected static string $resource = GameResource::class;
}
