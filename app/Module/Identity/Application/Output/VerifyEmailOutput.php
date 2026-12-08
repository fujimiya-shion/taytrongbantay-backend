<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Output;

use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use App\Shared\Output\BaseOutput;

final readonly class VerifyEmailOutput extends BaseOutput
{
    public function __construct(
        public User|Mentor $account,
        // true nếu email đã được xác thực từ trước (mở lại link cũ).
        public bool $alreadyVerified,
    ) {}
}
