<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Command;

use App\Shared\Command\BaseCommand;
use Illuminate\Foundation\Auth\User as Authenticatable;

final readonly class UpdateAvatarCommand extends BaseCommand
{
    /**
     * @param  string  $image  Nội dung file ảnh người dùng tải lên (JPG / PNG / WebP)
     */
    public function __construct(
        public Authenticatable $account,
        public string $image,
    ) {}
}
