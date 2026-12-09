<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Event;

use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Phát sau khi Admin duyệt đăng ký (#100). $account là tài khoản sau khi duyệt:
 * nếu Admin đổi loại thì là bản ghi mới ở bảng kia (id mới).
 * Dùng cho #58: chuyển lượt chơi của Khách (claim token) vào lịch sử tài khoản.
 */
final class RegistrationApproved implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly User|Mentor $account,
    ) {}
}
