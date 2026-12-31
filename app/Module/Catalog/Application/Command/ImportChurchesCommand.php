<?php

declare(strict_types=1);

namespace App\Module\Catalog\Application\Command;

use App\Shared\Command\BaseCommand;

final readonly class ImportChurchesCommand extends BaseCommand
{
    /**
     * @param  string  $path  đường dẫn file .csv hoặc .xlsx trên máy chủ
     */
    public function __construct(
        public string $path,
    ) {}
}
