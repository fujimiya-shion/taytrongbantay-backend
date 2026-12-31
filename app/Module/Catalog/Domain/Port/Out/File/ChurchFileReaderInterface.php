<?php

declare(strict_types=1);

namespace App\Module\Catalog\Domain\Port\Out\File;

use App\Module\Catalog\Domain\Exception\InvalidChurchFileException;

interface ChurchFileReaderInterface
{
    public const array COLUMNS = ['source_ref', 'name', 'level', 'parent_source_ref', 'province', 'ward'];

    /**
     * Đọc file danh sách Hội thánh, bỏ qua dòng trống.
     *
     * @return iterable<int, array<string, string>> số dòng trong file => giá trị theo tên cột (đã trim)
     *
     * @throws InvalidChurchFileException
     */
    public function read(string $path): iterable;
}
