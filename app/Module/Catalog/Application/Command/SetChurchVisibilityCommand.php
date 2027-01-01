<?php

declare(strict_types=1);

namespace App\Module\Catalog\Application\Command;

use App\Shared\Command\BaseCommand;

final readonly class SetChurchVisibilityCommand extends BaseCommand
{
    public function __construct(
        public int $id,
        public bool $isActive,
    ) {}
}
