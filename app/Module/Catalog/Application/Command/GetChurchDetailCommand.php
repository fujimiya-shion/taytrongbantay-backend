<?php

declare(strict_types=1);

namespace App\Module\Catalog\Application\Command;

use App\Core\Support\Criteria\QueryCriteria;
use App\Shared\Command\QueryCommand;

final readonly class GetChurchDetailCommand extends QueryCommand
{
    public function __construct(
        public int $id,
        QueryCriteria $criteria = new QueryCriteria,
    ) {
        parent::__construct($criteria);
    }
}
