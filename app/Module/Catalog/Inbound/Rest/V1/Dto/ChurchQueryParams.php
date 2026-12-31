<?php

declare(strict_types=1);

namespace App\Module\Catalog\Inbound\Rest\V1\Dto;

use App\Core\DTO\GenericQueryParams;
use App\Core\Support\Criteria\QueryCriteria;
use Illuminate\Support\Str;

/**
 * ?search=tan dinh&province=Đồng Nai&perPage=20&cursor=...
 * Tìm theo tên không phân biệt hoa thường và dấu (cột `search_name`), mặc định sắp theo tên.
 */
class ChurchQueryParams extends GenericQueryParams
{
    public ?string $province = null;

    public ?string $orderBy = 'name';

    public string $orderDirection = 'asc';

    protected function searchColumn(): string
    {
        return 'search_name';
    }

    protected function applyCustomCriteria(QueryCriteria $criteria): QueryCriteria
    {
        // Bảng `churches` không có cột `status`; endpoint cũng không lọc theo `ids`.
        $this->status = null;
        $this->ids = [];

        if ($this->search !== null) {
            $this->search = Str::ascii($this->search);
        }

        $criteria = parent::applyCustomCriteria($criteria)
            // Nhiều Hội thánh trùng tên: thêm id để cursor không bỏ sót / lặp dòng.
            ->orderBy('id', 'asc')
            // QueryCriteria::cursor() đưa perPage về mặc định, nên đặt lại.
            ->perPage($this->perPage);

        return $this->province === null ? $criteria : $criteria->where('province', $this->province);
    }
}
