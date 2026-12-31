<?php

declare(strict_types=1);

namespace App\Module\Catalog\Application\Output;

use App\Shared\Output\BaseOutput;

final readonly class ImportChurchesOutput extends BaseOutput
{
    /**
     * @param  array<int, list<string>>  $errors  số dòng trong file => các lỗi; những dòng này không được import
     */
    public function __construct(
        public int $created,
        public int $updated,
        public int $unchanged,
        public array $errors,
    ) {}
}
