<?php

declare(strict_types=1);

namespace App\Module\Admin\Application\Command;

use App\Shared\Command\BaseCommand;

final readonly class DeleteAdminCommand extends BaseCommand
{
    /**
     * @param  int  $actorId  Admin đang thao tác
     */
    public function __construct(
        public int $id,
        public int $actorId,
    ) {}
}
