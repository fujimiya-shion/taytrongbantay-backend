<?php

declare(strict_types=1);

namespace App\Module\Game\Application\Command;

use App\Shared\Command\BaseCommand;

final readonly class UpdateGameDefaultConfigCommand extends BaseCommand
{
    public function __construct(
        public int $gameId,
        public int $timePerQuestion,
        public int $lives,
        public bool $shuffleQuestions,
        public bool $shuffleAnswers,
        public bool $sound,
    ) {}
}
