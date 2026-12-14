<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Command;

use App\Module\Identity\Domain\Enum\AccountType;
use App\Shared\Command\BaseCommand;

final readonly class ApproveRegistrationCommand extends BaseCommand
{
    /**
     * @param  AccountType  $accountType  Loại tài khoản lúc đăng ký (bảng chứa $accountId)
     * @param  AccountType|null  $approveAs  Loại Admin chọn khi duyệt; null = giữ loại đã đăng ký
     * @param  int|null  $reviewedBy  Id Admin (bảng admins) thực hiện duyệt
     */
    public function __construct(
        public AccountType $accountType,
        public int $accountId,
        public ?AccountType $approveAs = null,
        public ?int $reviewedBy = null,
    ) {}
}
