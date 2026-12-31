<?php

declare(strict_types=1);

namespace App\Module\Game\Inbound\Rest\V1\Dto;

use App\Core\DTO\BaseQueryParams;

/**
 * Danh mục cố định 4 game nên chỉ có phân trang và sắp xếp, không có filter
 * (GenericQueryParams lọc theo cột `status` mà bảng `games` không có). Mặc định giữ thứ tự seed.
 */
class GameQueryParams extends BaseQueryParams
{
    public ?string $orderBy = 'id';

    public string $orderDirection = 'asc';
}
