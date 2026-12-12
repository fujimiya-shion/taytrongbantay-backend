<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Output;

use App\Shared\Output\BaseOutput;

abstract readonly class LoginAccountOutput extends BaseOutput
{
    public function __construct(
        // Token Sanctum (plain text) cấp cho lần đăng nhập này, chung cho mọi loại tài khoản.
        public string $token,
    ) {}
}
