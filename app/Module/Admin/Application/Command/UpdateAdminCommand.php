<?php

declare(strict_types=1);

namespace App\Module\Admin\Application\Command;

use App\Shared\Command\BaseCommand;

final readonly class UpdateAdminCommand extends BaseCommand
{
    /**
     * @param  ?string  $password  null = giữ mật khẩu cũ
     * @param  list<string>  $roles  Tên role (guard admin), thay toàn bộ role hiện có
     * @param  int  $actorId  Admin đang thao tác
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public ?string $password,
        public array $roles,
        public int $actorId,
    ) {}
}
