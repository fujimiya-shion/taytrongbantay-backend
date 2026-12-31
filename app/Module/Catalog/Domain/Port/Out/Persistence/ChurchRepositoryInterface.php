<?php

declare(strict_types=1);

namespace App\Module\Catalog\Domain\Port\Out\Persistence;

use App\Core\Repository\ReadRepositoryInterface;
use App\Core\Repository\WriteRepositoryInterface;

interface ChurchRepositoryInterface extends ReadRepositoryInterface, WriteRepositoryInterface
{
    /**
     * Thêm mới hoặc cập nhật theo source_ref. Không đổi is_active của Hội thánh đã có.
     *
     * @param  list<array{source_ref: string, name: string, level: string, parent_id: ?int, province: string, ward: ?string}>  $rows
     */
    public function upsertBySourceRef(array $rows): void;

    /**
     * Tỉnh/Thành có ít nhất một Hội thánh đang hiển thị, sắp theo tên.
     *
     * @return list<string>
     */
    public function provincesOfActiveChurches(): array;
}
