<?php

declare(strict_types=1);

namespace App\Module\Game\Infrastructure\Seeder;

use App\Module\Game\Domain\Enum\GameCode;
use App\Module\Game\Domain\Enum\GameInputType;
use App\Module\Game\Domain\Enum\QuestionType;
use App\Module\Game\Domain\Port\Out\Persistence\GameRepositoryInterface;
use Illuminate\Database\Seeder;

/**
 * Tạo 4 game của giai đoạn 1 (BRD mục 4). Chạy lại nhiều lần vẫn an toàn: đối chiếu theo `code`,
 * game đã có chỉ đồng bộ tên, cách nhận diện và loại câu hỏi; `default_config` giữ nguyên vì Admin sửa được (#117).
 */
class GameDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $gameRepository = app(GameRepositoryInterface::class);

        foreach (self::games() as $game) {
            $existing = $gameRepository->findByCode($game['code']);

            if ($existing === null) {
                $gameRepository->create($game);

                continue;
            }

            unset($game['default_config']);
            $gameRepository->update((int) $existing->getKey(), $game);
        }
    }

    /**
     * @return list<array{code: GameCode, name: string, input_type: GameInputType, supported_question_types: list<array{type: string, min_answers: ?int, max_answers: ?int}>, default_config: array{time_per_question: int, lives: int, shuffle_questions: bool, shuffle_answers: bool, sound: bool}}>
     */
    private static function games(): array
    {
        return [
            [
                'code' => GameCode::HeadTilt,
                'name' => 'Quiz Nghiêng Đầu',
                'input_type' => GameInputType::Face,
                'supported_question_types' => [
                    self::supports(QuestionType::TrueFalse, 2, 2),
                    self::supports(QuestionType::SingleChoice, 2, 2),
                ],
                'default_config' => self::defaultConfig(),
            ],
            [
                'code' => GameCode::FruitSlash,
                'name' => 'Chém Hoa Quả / Bắt Bong Bóng',
                'input_type' => GameInputType::Hand,
                'supported_question_types' => [
                    self::supports(QuestionType::TrueFalse, 2, 2),
                    self::supports(QuestionType::SingleChoice, 2, 4),
                ],
                'default_config' => self::defaultConfig(),
            ],
            [
                'code' => GameCode::FingerCount,
                'name' => 'Đếm Ngón Tay',
                'input_type' => GameInputType::Hand,
                'supported_question_types' => [
                    self::supports(QuestionType::SingleChoice, 4, 4),
                ],
                'default_config' => self::defaultConfig(),
            ],
            [
                'code' => GameCode::FlyingWords,
                'name' => 'Bắt Từ Bay',
                'input_type' => GameInputType::Hand,
                'supported_question_types' => [
                    self::supports(QuestionType::WordOrdering, null, null),
                ],
                // Ghép câu cần nhiều thời gian hơn chọn đáp án.
                'default_config' => self::defaultConfig(timePerQuestion: 30),
            ],
        ];
    }

    /**
     * @return array{type: string, min_answers: ?int, max_answers: ?int}
     */
    private static function supports(QuestionType $type, ?int $minAnswers, ?int $maxAnswers): array
    {
        return ['type' => $type->value, 'min_answers' => $minAnswers, 'max_answers' => $maxAnswers];
    }

    /**
     * @return array{time_per_question: int, lives: int, shuffle_questions: bool, shuffle_answers: bool, sound: bool}
     */
    private static function defaultConfig(int $timePerQuestion = 15): array
    {
        return [
            'time_per_question' => $timePerQuestion,
            'lives' => 3,
            'shuffle_questions' => true,
            'shuffle_answers' => true,
            'sound' => true,
        ];
    }
}
