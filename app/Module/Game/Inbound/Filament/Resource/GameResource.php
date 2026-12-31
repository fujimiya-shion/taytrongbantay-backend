<?php

declare(strict_types=1);

namespace App\Module\Game\Inbound\Filament\Resource;

use App\Module\Game\Application\Command\UpdateGameDefaultConfigCommand;
use App\Module\Game\Application\UseCase\UpdateGameDefaultConfigUseCase;
use App\Module\Game\Domain\Enum\GameInputType;
use App\Module\Game\Domain\Model\Game;
use App\Module\Game\Inbound\Filament\Resource\Page\ManageGames;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Màn Game (/admin/games, US-03.04 #45): xem 4 game và sửa cấu hình mặc định. Chỉ đăng ký vào panel /admin.
 * Ghi dữ liệu đi qua UpdateGameDefaultConfigUseCase; quyền theo GamePolicy.
 */
class GameResource extends Resource
{
    protected static ?string $model = Game::class;

    protected static ?string $slug = 'games';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPuzzlePiece;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 20;

    public static function getNavigationGroup(): ?string
    {
        return __('admin::navigation.groups.catalog');
    }

    public static function getModelLabel(): string
    {
        return __('game::games.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('game::games.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('default_config.time_per_question')
                    ->label(__('game::games.config.time_per_question'))
                    ->suffix(__('game::games.seconds'))
                    ->required()
                    ->integer()
                    ->minValue(5)
                    ->maxValue(300),
                TextInput::make('default_config.lives')
                    ->label(__('game::games.config.lives'))
                    ->required()
                    ->integer()
                    ->minValue(1)
                    ->maxValue(10),
                Toggle::make('default_config.shuffle_questions')
                    ->label(__('game::games.config.shuffle_questions')),
                Toggle::make('default_config.shuffle_answers')
                    ->label(__('game::games.config.shuffle_answers')),
                Toggle::make('default_config.sound')
                    ->label(__('game::games.config.sound')),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id')
            ->paginated(false)
            ->columns([
                TextColumn::make('name')
                    ->label(__('game::games.columns.name')),
                TextColumn::make('input_type')
                    ->label(__('game::games.columns.input_type'))
                    ->badge()
                    ->formatStateUsing(fn (GameInputType $state): string => __('game::games.input_types.'.$state->value)),
                TextColumn::make('question_types')
                    ->label(__('game::games.columns.question_types'))
                    ->state(fn (Game $record): array => array_map(self::questionTypeLabel(...), $record->supported_question_types))
                    ->listWithLineBreaks(),
                TextColumn::make('default_config.time_per_question')
                    ->label(__('game::games.config.time_per_question'))
                    ->suffix(' '.__('game::games.seconds')),
                TextColumn::make('default_config.lives')
                    ->label(__('game::games.config.lives')),
                IconColumn::make('default_config.shuffle_questions')
                    ->label(__('game::games.config.shuffle_questions'))
                    ->boolean(),
                IconColumn::make('default_config.shuffle_answers')
                    ->label(__('game::games.config.shuffle_answers'))
                    ->boolean(),
                IconColumn::make('default_config.sound')
                    ->label(__('game::games.config.sound'))
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make()
                    ->modalHeading(fn (Game $record): string => __('game::games.edit_heading', ['name' => $record->name]))
                    ->using(fn (array $data, Game $record): Game => app(UpdateGameDefaultConfigUseCase::class)->execute(
                        new UpdateGameDefaultConfigCommand(
                            gameId: (int) $record->getKey(),
                            timePerQuestion: (int) $data['default_config']['time_per_question'],
                            lives: (int) $data['default_config']['lives'],
                            shuffleQuestions: (bool) $data['default_config']['shuffle_questions'],
                            shuffleAnswers: (bool) $data['default_config']['shuffle_answers'],
                            sound: (bool) $data['default_config']['sound'],
                        ),
                    )->game),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGames::route('/'),
        ];
    }

    /**
     * @param  array{type: string, min_answers: ?int, max_answers: ?int}  $supported
     */
    private static function questionTypeLabel(array $supported): string
    {
        $label = __('game::games.question_types.'.$supported['type']);

        if ($supported['min_answers'] === null) {
            return $label;
        }

        $count = $supported['min_answers'] === $supported['max_answers']
            ? (string) $supported['min_answers']
            : $supported['min_answers'].'–'.$supported['max_answers'];

        return __('game::games.answer_count', ['type' => $label, 'count' => $count]);
    }
}
