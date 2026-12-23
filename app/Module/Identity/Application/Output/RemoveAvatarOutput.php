<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Output;

use App\Shared\Output\BaseOutput;
use Illuminate\Foundation\Auth\User as Authenticatable;

final readonly class RemoveAvatarOutput extends BaseOutput
{
    public function __construct(
        public Authenticatable $account,
    ) {}
}
