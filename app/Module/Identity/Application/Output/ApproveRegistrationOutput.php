<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Output;

use App\Shared\Output\BaseOutput;
use Illuminate\Contracts\Auth\Authenticatable;

final readonly class ApproveRegistrationOutput extends BaseOutput
{
    public function __construct(
        // Tài khoản sau khi duyệt: đổi loại thì là bản ghi mới ở bảng kia (id mới).
        public Authenticatable $account,
    ) {}
}
