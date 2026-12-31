<?php

declare(strict_types=1);

namespace App\Module\Game\Test\Feature;

use App\Module\Game\Domain\Enum\GameCode;
use App\Module\Game\Domain\Model\Game;
use App\Module\Game\Infrastructure\Seeder\GameDatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class GameDatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    // US-03.04 AC1: seeder chạy trên database mới tạo đủ 4 game với đúng supported_question_types.
    public function test_ac1_database_seeder_creates_the_four_games(): void
    {
        config(['admin.account.email' => 'root@example.com', 'admin.account.password' => 'secret1234']);

        $this->seed();

        $this->assertEqualsCanonicalizing(GameCode::cases(), Game::query()->pluck('code')->all());
    }

    /**
     * @return array<string, array{0: GameCode, 1: array<string, array{0: ?int, 1: ?int}>}>
     */
    public static function supportedQuestionTypes(): array
    {
        return [
            'head tilt: 2 answers only' => [GameCode::HeadTilt, ['true_false' => [2, 2], 'single_choice' => [2, 2]]],
            'fruit slash: 2-4 answers' => [GameCode::FruitSlash, ['true_false' => [2, 2], 'single_choice' => [2, 4]]],
            'finger count: 4 answers' => [GameCode::FingerCount, ['single_choice' => [4, 4]]],
            'flying words: word ordering' => [GameCode::FlyingWords, ['word_ordering' => [null, null]]],
        ];
    }

    /**
     * @param  array<string, array{0: ?int, 1: ?int}>  $expected
     */
    #[DataProvider('supportedQuestionTypes')]
    public function test_ac1_games_have_the_correct_supported_question_types(GameCode $code, array $expected): void
    {
        $this->seed(GameDatabaseSeeder::class);

        $actual = collect($this->game($code)->supported_question_types)
            ->mapWithKeys(fn (array $supported): array => [
                $supported['type'] => [$supported['min_answers'], $supported['max_answers']],
            ])
            ->all();

        $this->assertSame($expected, $actual);
    }

    public function test_reseeding_does_not_duplicate_and_keeps_config_edited_by_admin(): void
    {
        $this->seed(GameDatabaseSeeder::class);
        $game = $this->game(GameCode::HeadTilt);
        $editedConfig = [...$game->default_config, 'time_per_question' => 45, 'sound' => false];
        $game->update(['name' => 'Old name', 'default_config' => $editedConfig]);

        $this->seed(GameDatabaseSeeder::class);

        $this->assertSame(4, Game::query()->count());
        $game->refresh();
        $this->assertSame('Quiz Nghiêng Đầu', $game->name);
        $this->assertEquals($editedConfig, $game->default_config);
    }

    private function game(GameCode $code): Game
    {
        return Game::query()->where('code', $code->value)->firstOrFail();
    }
}
