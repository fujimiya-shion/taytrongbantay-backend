<?php

declare(strict_types=1);

namespace App\Module\Game\Test\Feature;

use App\Module\Game\Infrastructure\Seeder\GameDatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class GameApiTest extends TestCase
{
    use RefreshDatabase;

    private const URI = '/api/v1/games';

    public function test_guest_gets_the_four_games_in_seeded_order(): void
    {
        $this->seed(GameDatabaseSeeder::class);

        $this->getJson(self::URI)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total', 4)
            ->assertJsonPath('data.data.*.code', ['head_tilt', 'fruit_slash', 'finger_count', 'flying_words'])
            ->assertJsonPath('data.data.*.input_type', ['face', 'hand', 'hand', 'hand']);
    }

    public function test_game_exposes_only_the_contract_fields(): void
    {
        $this->seed(GameDatabaseSeeder::class);

        $game = $this->getJson(self::URI)->assertOk()->json('data.data.0');

        $this->assertSame(
            ['id', 'code', 'name', 'input_type', 'supported_question_types', 'default_config'],
            array_keys($game),
        );
        $this->assertSame('Quiz Nghiêng Đầu', $game['name']);
        $this->assertEquals([
            'time_per_question' => 15,
            'lives' => 3,
            'shuffle_questions' => true,
            'shuffle_answers' => true,
            'sound' => true,
        ], $game['default_config']);
    }

    public function test_list_is_empty_before_seeding(): void
    {
        $this->getJson(self::URI)
            ->assertOk()
            ->assertJsonPath('data.total', 0)
            ->assertJsonPath('data.data', []);
    }

    public function test_list_supports_paging_and_ignores_unknown_filters_and_sorts(): void
    {
        $this->seed(GameDatabaseSeeder::class);

        $this->getJson(self::URI.'?perPage=3&page=2&status=active&orderBy=default_config')
            ->assertOk()
            ->assertJsonPath('data.total', 4)
            ->assertJsonCount(1, 'data.data');
    }
}
