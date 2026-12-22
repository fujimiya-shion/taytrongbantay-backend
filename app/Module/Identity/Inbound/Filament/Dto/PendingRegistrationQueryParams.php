<?php

declare(strict_types=1);

namespace App\Module\Identity\Inbound\Filament\Dto;

use App\Core\DTO\GenericQueryParams;
use App\Core\Support\Criteria\QueryCriteria;
use App\Module\Identity\Domain\Enum\AccountType;

/**
 * Bộ lọc màn "Đăng ký chờ duyệt" (#101) → `QueryCriteria`:
 * `search` (họ tên hoặc email), `accountType`, `church` (mã số → `church_id`, chữ → `church_other` ILIKE),
 * `fromDate` / `toDate` (ngày đăng ký).
 */
final class PendingRegistrationQueryParams extends GenericQueryParams
{
    public ?AccountType $accountType = null;

    public ?string $church = null;

    protected function searchColumn(): string
    {
        return 'search_text';
    }

    protected function applyCustomCriteria(QueryCriteria $criteria): QueryCriteria
    {
        $criteria = parent::applyCustomCriteria($criteria);

        if ($this->accountType !== null) {
            $criteria = $criteria->where('account_type', $this->accountType->value);
        }

        if ($this->church !== null && $this->church !== '') {
            // Danh bạ Hội thánh (US-03) chưa có: mã số thì so `church_id`, còn lại tìm trong tên tự nhập.
            $criteria = ctype_digit($this->church)
                ? $criteria->where('church_id', (int) $this->church)
                : $criteria->where('church_other', 'ilike', '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $this->church).'%');
        }

        return $criteria;
    }
}
