<?php

declare(strict_types=1);

namespace App\Module\Catalog\Application\Command;

use App\Module\Catalog\Domain\Enum\ChurchLevel;
use App\Shared\Command\BaseCommand;

final readonly class UpdateChurchCommand extends BaseCommand
{
    public function __construct(
        public int $id,
        public string $name,
        public ChurchLevel $level,
        public ?int $parentId,
        public string $province,
        public ?string $ward,
    ) {}
}
