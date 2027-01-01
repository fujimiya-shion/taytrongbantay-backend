<?php

declare(strict_types=1);

namespace App\Module\Catalog\Inbound\Filament\Resource;

use App\Module\Admin\Inbound\Filament\Resource\AdminResource;
use App\Module\Catalog\Application\Command\SetChurchVisibilityCommand;
use App\Module\Catalog\Application\Command\UpdateChurchCommand;
use App\Module\Catalog\Application\UseCase\ImportChurchesUseCase;
use App\Module\Catalog\Application\UseCase\SetChurchVisibilityUseCase;
use App\Module\Catalog\Application\UseCase\UpdateChurchUseCase;
use App\Module\Catalog\Domain\Enum\ChurchLevel;
use App\Module\Catalog\Domain\Model\Church;
use App\Module\Catalog\Inbound\Filament\Resource\Page\ManageChurches;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Màn Hội thánh (#113, US #43): danh sách, tìm kiếm, lọc, thêm / sửa / ẩn. Không có xoá.
 * Ghi dữ liệu đi qua use case (Create/Update/SetChurchVisibility); quyền vào màn theo ChurchPolicy.
 */
class ChurchResource extends Resource
{
    protected static ?string $model = Church::class;

    protected static ?string $slug = 'churches';

    /** Giữ cách viết "Hội thánh", không đổi thành "Hội Thánh". */
    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 10;

    public static function getModelLabel(): string
    {
        return __('catalog::church.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('catalog::church.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin::navigation.groups.catalog');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('catalog::church.fields.name'))
                    ->required()
                    ->maxLength(ImportChurchesUseCase::MAX_LENGTHS['name']),
                Select::make('level')
                    ->label(__('catalog::church.fields.level'))
                    ->options(self::levelOptions())
                    ->enum(ChurchLevel::class)
                    ->required()
                    ->live(),
                Select::make('parent_id')
                    ->label(__('catalog::church.fields.parent'))
                    ->relationship(
                        'parent',
                        'name',
                        fn (Builder $query): Builder => $query->where('level', ChurchLevel::ChiHoi),
                        ignoreRecord: true,
                    )
                    ->getOptionLabelFromRecordUsing(fn (Church $record): string => "{$record->name} ({$record->province})")
                    ->searchable()
                    ->visible(fn (Get $get): bool => filled($get('level')) && $get('level') !== ChurchLevel::ChiHoi),
                TextInput::make('province')
                    ->label(__('catalog::church.fields.province'))
                    // Gợi ý tên đang dùng để không tạo thêm cách viết khác của cùng một tỉnh.
                    ->datalist(fn (): array => self::provinceOptions())
                    ->required()
                    ->maxLength(ImportChurchesUseCase::MAX_LENGTHS['province']),
                TextInput::make('ward')
                    ->label(__('catalog::church.fields.ward'))
                    ->maxLength(ImportChurchesUseCase::MAX_LENGTHS['ward']),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('parent'))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label(__('catalog::church.fields.name'))->searchable()->sortable()->wrap(),
                TextColumn::make('level')
                    ->label(__('catalog::church.fields.level'))
                    ->badge()
                    ->formatStateUsing(fn (ChurchLevel $state): string => self::levelOptions()[$state->value]),
                TextColumn::make('parent.name')->label(__('catalog::church.fields.parent'))->placeholder('—')->wrap(),
                TextColumn::make('province')->label(__('catalog::church.fields.province'))->searchable()->sortable(),
                TextColumn::make('ward')->label(__('catalog::church.fields.ward'))->searchable()->placeholder('—'),
                IconColumn::make('is_active')->label(__('catalog::church.fields.is_active'))->boolean(),
                TextColumn::make('source_ref')
                    ->label(__('catalog::church.fields.source_ref'))
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('level')
                    ->label(__('catalog::church.fields.level'))
                    ->options(self::levelOptions()),
                SelectFilter::make('province')
                    ->label(__('catalog::church.fields.province'))
                    ->options(fn (): array => self::provinceOptions())
                    ->searchable(),
                TernaryFilter::make('is_active')->label(__('catalog::church.fields.is_active')),
            ])
            ->recordActions([
                EditAction::make()
                    ->using(fn (array $data, Church $record, EditAction $action): Church => AdminResource::guard(
                        $action,
                        fn () => app(UpdateChurchUseCase::class)->execute(new UpdateChurchCommand(
                            id: $record->id,
                            name: $data['name'],
                            level: $data['level'],
                            parentId: $data['parent_id'] ?? null,
                            province: $data['province'],
                            ward: $data['ward'],
                        ))->church,
                    )),
                Action::make('hide')
                    ->label(__('catalog::church.hide'))
                    ->icon(Heroicon::OutlinedEyeSlash)
                    ->color('danger')
                    ->visible(fn (Church $record): bool => $record->is_active)
                    ->authorize('update')
                    ->requiresConfirmation()
                    ->modalHeading(fn (Church $record): string => __('catalog::church.hide').' '.$record->name)
                    ->modalDescription(__('catalog::church.hide_confirm'))
                    ->successNotificationTitle(__('catalog::church.hidden'))
                    ->action(fn (Church $record, Action $action) => self::setVisibility($record, false, $action)),
                Action::make('show')
                    ->label(__('catalog::church.show'))
                    ->icon(Heroicon::OutlinedEye)
                    ->visible(fn (Church $record): bool => ! $record->is_active)
                    ->authorize('update')
                    ->successNotificationTitle(__('catalog::church.shown'))
                    ->action(fn (Church $record, Action $action) => self::setVisibility($record, true, $action)),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageChurches::route('/'),
        ];
    }

    private static function setVisibility(Church $record, bool $isActive, Action $action): void
    {
        app(SetChurchVisibilityUseCase::class)->execute(new SetChurchVisibilityCommand($record->id, $isActive));
        $action->success();
    }

    /**
     * @return array<string, string>
     */
    private static function levelOptions(): array
    {
        return __('catalog::church.levels');
    }

    /**
     * @return array<string, string>
     */
    private static function provinceOptions(): array
    {
        return Church::query()->distinct()->orderBy('province')->pluck('province', 'province')->all();
    }
}
