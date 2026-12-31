<?php

declare(strict_types=1);

namespace App\Module\Catalog\Application\Output;

use App\Module\Catalog\Domain\Model\Church;
use App\Shared\Output\BaseOutput;

final readonly class GetChurchDetailOutput extends BaseOutput
{
    public function __construct(
        public Church $church,
    ) {}
}
