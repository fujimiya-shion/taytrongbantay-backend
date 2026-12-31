<?php

declare(strict_types=1);

namespace App\Module\Game\Application\Output;

use App\Module\Game\Domain\Model\Game;
use App\Shared\Output\BaseOutput;

final readonly class UpdateGameDefaultConfigOutput extends BaseOutput
{
    public function __construct(public Game $game) {}
}
