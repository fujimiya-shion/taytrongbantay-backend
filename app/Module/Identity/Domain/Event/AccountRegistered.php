<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Event;

use App\Module\Identity\Domain\Enum\AccountType;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Lớp chung cho sự kiện đăng ký xong (Thiếu niên: UserRegistered, ACHD: MentorRegistered).
 * Listener nhận AccountRegistered thay vì UserRegistered|MentorRegistered.
 */
abstract class AccountRegistered
{
    use Dispatchable, SerializesModels;

    abstract public function account(): Authenticatable;

    abstract public function accountType(): AccountType;
}
