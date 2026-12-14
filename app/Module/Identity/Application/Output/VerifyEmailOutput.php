<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Output;

use App\Shared\Output\BaseOutput;
use Illuminate\Contracts\Auth\Authenticatable;

final readonly class VerifyEmailOutput extends BaseOutput
{
    public function __construct(
        // User (Thiếu niên) hoặc Mentor (ACHD).
        public Authenticatable $account,
        // true nếu email đã được xác thực từ trước (mở lại link cũ).
        public bool $alreadyVerified,
    ) {}
}
