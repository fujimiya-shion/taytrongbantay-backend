<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Event;

use App\Module\Identity\Domain\Enum\AccountType;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Lớp chung cho sự kiện Admin duyệt đăng ký (#100): UserRegistrationApproved (Thiếu niên),
 * MentorRegistrationApproved (ACHD). account() là tài khoản sau khi duyệt: nếu Admin đổi loại
 * thì là bản ghi mới ở bảng kia (id mới).
 * Dùng cho #58: chuyển lượt chơi của Khách (claim token) vào lịch sử tài khoản. Laravel gọi listener
 * theo đúng class event, nên listener cần khai báo cho từng event con.
 */
abstract class RegistrationApproved implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    abstract public function account(): Authenticatable;

    abstract public function accountType(): AccountType;
}
