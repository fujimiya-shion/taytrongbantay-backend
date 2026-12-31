<?php

declare(strict_types=1);

namespace App\Module\Game\Application\UseCase;

use App\Module\Game\Application\Command\UpdateGameDefaultConfigCommand;
use App\Module\Game\Application\Output\UpdateGameDefaultConfigOutput;
use App\Module\Game\Domain\Model\Game;
use App\Module\Game\Domain\Port\Out\Persistence\GameRepositoryInterface;
use App\Shared\UseCase\UseCase;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final class UpdateGameDefaultConfigUseCase implements UseCase
{
    public function __construct(private readonly GameRepositoryInterface $gameRepository) {}

    public function execute(UpdateGameDefaultConfigCommand $command): UpdateGameDefaultConfigOutput
    {
        $game = $this->gameRepository->findById($command->gameId);
        if (! $game instanceof Game) {
            throw (new ModelNotFoundException)->setModel(Game::class, [$command->gameId]);
        }

        /** @var Game $updated */
        $updated = $this->gameRepository->update($command->gameId, [
            // Giữ các khoá mà form chưa có (vd giao diện), chỉ ghi đè khoá được sửa.
            'default_config' => [
                ...$game->default_config,
                'time_per_question' => $command->timePerQuestion,
                'lives' => $command->lives,
                'shuffle_questions' => $command->shuffleQuestions,
                'shuffle_answers' => $command->shuffleAnswers,
                'sound' => $command->sound,
            ],
        ]);

        return new UpdateGameDefaultConfigOutput($updated);
    }
}
