<?php

declare(strict_types=1);

namespace App\Module\Game\Test\Feature;

use App\Module\Admin\Domain\Model\Admin;
use App\Module\Admin\Infrastructure\Seeder\AdminRoleSeeder;
use App\Module\Game\Application\Command\UpdateGameDefaultConfigCommand;
use App\Module\Game\Application\UseCase\UpdateGameDefaultConfigUseCase;
use App\Module\Game\Domain\Enum\GameCode;
use App\Module\Game\Domain\Model\Game;
use App\Module\Game\Inbound\Filament\Resource\GameResource;
use App\Module\Game\Inbound\Filament\Resource\Page\ManageGames;
use App\Module\Game\Infrastructure\Seeder\GameDatabaseSeeder;
use App\Shared\Security\PasswordHasher;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Màn Game (/admin/games) và UpdateGameDefaultConfigUseCase. */
final class ManageGamesTest extends TestCase
{
    use RefreshDatabase;

    private const CONFIG = [
        'time_per_question' => 40,
        'lives' => 5,
        'shuffle_questions' => false,
        'shuffle_answers' => true,
        'sound' => false,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([AdminRoleSeeder::class, GameDatabaseSeeder::class]);
        Role::create(['name' => 'game_viewer', 'guard_name' => 'admin'])->givePermissionTo('ViewAny:Game');
    }

    /**
     * @return array<string, array{0: string, 1: int}>
     */
    public static function screenAccess(): array
    {
        return [
            'super_admin' => ['super_admin', 200],
            'admin' => ['admin', 200],
            'dev_team' => ['dev_team', 403],
        ];
    }

    #[DataProvider('screenAccess')]
    public function test_games_screen_follows_permissions(string $role, int $status): void
    {
        $this->actingAs($this->admin($role), 'admin')
            ->get('/'.config('admin.path').'/games')
            ->assertStatus($status);
    }

    public function test_games_screen_is_not_registered_in_mentor_panel(): void
    {
        $this->assertContains(GameResource::class, Filament::getPanel('admin')->getResources());
        $this->assertNotContains(GameResource::class, Filament::getPanel('mentor')->getResources());
    }

    public function test_screen_lists_the_games_without_create_or_delete(): void
    {
        $this->loginFilament('super_admin');

        Livewire::test(ManageGames::class)
            ->assertCanSeeTableRecords(Game::query()->get())
            ->assertSee(__('game::games.answer_count', ['type' => __('game::games.question_types.single_choice'), 'count' => '2–4']))
            ->assertActionDoesNotExist('create')
            ->assertActionDoesNotExist(TestAction::make('delete')->table($this->game()));
    }

    public function test_admin_edits_default_config_from_screen(): void
    {
        $this->loginFilament('admin');

        Livewire::test(ManageGames::class)
            ->callAction(TestAction::make('edit')->table($this->game()), data: ['default_config' => self::CONFIG])
            ->assertHasNoFormErrors();

        $this->assertEquals(self::CONFIG, $this->game()->default_config);
        $this->assertSame(15, $this->game(GameCode::FruitSlash)->default_config['time_per_question']);
    }

    /**
     * @return array<string, array{0: string, 1: mixed}>
     */
    public static function invalidConfig(): array
    {
        return [
            'time missing' => ['time_per_question', null],
            'time too short' => ['time_per_question', 4],
            'time too long' => ['time_per_question', 301],
            'no lives' => ['lives', 0],
            'too many lives' => ['lives', 11],
        ];
    }

    #[DataProvider('invalidConfig')]
    public function test_screen_rejects_invalid_config(string $field, mixed $value): void
    {
        $this->loginFilament('admin');
        $before = $this->game()->default_config;

        Livewire::test(ManageGames::class)
            ->callAction(TestAction::make('edit')->table($this->game()), data: ['default_config' => [...self::CONFIG, $field => $value]])
            ->assertHasFormErrors(["default_config.{$field}"]);

        $this->assertEquals($before, $this->game()->default_config);
    }

    public function test_role_with_view_permission_only_cannot_edit(): void
    {
        $this->loginFilament('game_viewer');

        Livewire::test(ManageGames::class)
            ->assertCanSeeTableRecords(Game::query()->get())
            ->assertActionHidden(TestAction::make('edit')->table($this->game()));
    }

    public function test_use_case_keeps_config_keys_outside_the_form(): void
    {
        $game = $this->game();
        $game->update(['default_config' => [...$game->default_config, 'theme' => 'galaxy']]);

        $output = app(UpdateGameDefaultConfigUseCase::class)->execute($this->command((int) $game->id));

        $this->assertEquals([...self::CONFIG, 'theme' => 'galaxy'], $output->game->default_config);
    }

    public function test_use_case_fails_when_game_does_not_exist(): void
    {
        $this->expectException(ModelNotFoundException::class);

        app(UpdateGameDefaultConfigUseCase::class)->execute($this->command(999999));
    }

    private function command(int $gameId): UpdateGameDefaultConfigCommand
    {
        return new UpdateGameDefaultConfigCommand(
            gameId: $gameId,
            timePerQuestion: self::CONFIG['time_per_question'],
            lives: self::CONFIG['lives'],
            shuffleQuestions: self::CONFIG['shuffle_questions'],
            shuffleAnswers: self::CONFIG['shuffle_answers'],
            sound: self::CONFIG['sound'],
        );
    }

    private function game(GameCode $code = GameCode::HeadTilt): Game
    {
        return Game::query()->where('code', $code->value)->firstOrFail();
    }

    private function admin(string $role): Admin
    {
        $admin = Admin::query()->create([
            'name' => 'Admin',
            'email' => $role.'@example.com',
            'password' => PasswordHasher::hash('secret1234'),
        ]);
        $admin->assignRole($role);

        return $admin;
    }

    private function loginFilament(string $role): void
    {
        $this->actingAs($this->admin($role), 'admin');
        Filament::setCurrentPanel('admin');
    }
}
