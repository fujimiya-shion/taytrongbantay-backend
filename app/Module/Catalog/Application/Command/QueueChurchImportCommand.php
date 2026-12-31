<?php

declare(strict_types=1);

namespace App\Module\Catalog\Application\Command;

use App\Shared\Command\BaseCommand;

final readonly class QueueChurchImportCommand extends BaseCommand
{
    /**
     * @param  string  $fileName  tên file Admin đã chọn
     * @param  string  $contents  nội dung file
     */
    public function __construct(
        public string $fileName,
        public string $contents,
    ) {}
}
