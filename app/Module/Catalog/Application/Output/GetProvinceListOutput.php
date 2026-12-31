<?php

declare(strict_types=1);

namespace App\Module\Catalog\Application\Output;

use App\Shared\Output\BaseOutput;

final readonly class GetProvinceListOutput extends BaseOutput
{
    /**
     * @param  list<string>  $provinces
     */
    public function __construct(public array $provinces) {}
}
