<?php

declare(strict_types=1);

namespace App\Module\Admin\Application\Command;

use App\Shared\Command\BaseCommand;

final readonly class CreateAdminCommand extends BaseCommand
{
    /**
     * @param  list<string>  $roles  Tên role (guard admin)
     * @param  int  $actorId  Admin đang thao tác
     */
    public function __construct(
        public string $name,
        public string $email,
        public string $password,
        public array $roles,
        public int $actorId,
    ) {}
}
