<?php

declare(strict_types=1);

namespace App\Module\Catalog\Domain\Port\Out\Queue;

interface ChurchImportQueueInterface
{
    /**
     * Đưa file đã lưu trên media disk vào hàng đợi import. Import xong thì file được xoá.
     */
    public function push(string $path, string $fileName): void;

    /**
     * Lần import gần nhất. `output` và `error` cùng null là đang xử lý.
     *
     * @return array{file: string, output: ?array{created: int, updated: int, unchanged: int, errors: array<int, list<string>>}, error: ?string}|null
     */
    public function latest(): ?array;
}
