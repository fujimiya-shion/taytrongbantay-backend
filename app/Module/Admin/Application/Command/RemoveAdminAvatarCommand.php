<?php

declare(strict_types=1);

namespace App\Module\Admin\Application\Command;

use App\Shared\Command\BaseCommand;

final readonly class RemoveAdminAvatarCommand extends BaseCommand
{
    /**
     * @param  int  $id  Tài khoản bị gỡ ảnh
     * @param  int  $actorId  Admin đang thao tác
     */
    public function __construct(
        public int $id,
        public int $actorId,
    ) {}
}
