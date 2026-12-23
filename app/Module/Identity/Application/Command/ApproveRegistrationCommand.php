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
     * @param  int|null  $reviewedBy  Id người duyệt (bảng theo $reviewerType)
     * @param  bool  $parentalConsentConfirmed  Người duyệt xác nhận đã có đồng ý của phụ huynh (giấy lưu tại Hội thánh);
     *                                          bắt buộc khi duyệt thành Thiếu niên chưa đủ tuổi (#41)
     * @param  string  $reviewerType  Alias morph của người duyệt; hiện chỉ `admin`, `mentor` khi ACHD được duyệt (#206)
     */
    public function __construct(
        public AccountType $accountType,
        public int $accountId,
        public ?AccountType $approveAs = null,
        public ?int $reviewedBy = null,
        public bool $parentalConsentConfirmed = false,
        public string $reviewerType = 'admin',
    ) {}
}
