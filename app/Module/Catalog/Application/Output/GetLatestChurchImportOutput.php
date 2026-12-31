<?php

declare(strict_types=1);

namespace App\Module\Catalog\Application\Output;

use App\Shared\Output\BaseOutput;

/**
 * Chưa có lần import nào thì cả ba đều null; có `file` mà `output` và `error` cùng null là đang xử lý.
 */
final readonly class GetLatestChurchImportOutput extends BaseOutput
{
    public function __construct(
        public ?string $file = null,
        public ?ImportChurchesOutput $output = null,
        public ?string $error = null,
    ) {}
}
