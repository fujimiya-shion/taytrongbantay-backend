<?php

declare(strict_types=1);

namespace App\Module\Catalog\Inbound\Filament\Page;

use App\Module\Catalog\Application\Command\QueueChurchImportCommand;
use App\Module\Catalog\Application\Output\GetLatestChurchImportOutput;
use App\Module\Catalog\Application\UseCase\GetLatestChurchImportUseCase;
use App\Module\Catalog\Application\UseCase\QueueChurchImportUseCase;
use App\Shared\Command\VoidCommand;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Màn "Import Hội thánh" (#112, US #42): tải file lên, import chạy trong queue,
 * trang tự cập nhật rồi hiện kết quả của lần import gần nhất và các dòng lỗi.
 *
 * Quyền: permission Shield của page (sinh khi chạy `db:seed`), kiểm tra cả khi mở trang lẫn khi chạy action.
 */
final class ImportChurches extends Page implements HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static ?int $navigationSort = 20;

    protected static ?string $slug = 'import-churches';

    public static function getNavigationLabel(): string
    {
        return __('catalog::church_import.page.title');
    }

    public static function getNavigationGroup(): ?string
    {
        // Nhóm menu do panel /admin (module Admin) quy định.
        return __('admin::navigation.groups.catalog');
    }

    public function getTitle(): string
    {
        return __('catalog::church_import.page.title');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('import')
                ->label(__('catalog::church_import.page.upload'))
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->authorize(fn (): bool => self::canAccess())
                ->disabled(fn (): bool => self::isProcessing())
                ->schema([
                    FileUpload::make('file')
                        ->label(__('catalog::church_import.page.file'))
                        ->helperText(__('catalog::church_import.page.file_help'))
                        // CSV thường được nhận là text/plain; đuôi file và nội dung do bộ đọc file kiểm tra.
                        ->acceptedFileTypes([
                            'text/csv',
                            'text/plain',
                            'application/csv',
                            'application/vnd.ms-excel',
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        ])
                        ->maxSize(5120)
                        ->storeFiles(false)
                        ->required(),
                ])
                ->action(function (array $data, QueueChurchImportUseCase $useCase): void {
                    $useCase->execute(new QueueChurchImportCommand(
                        fileName: $data['file']->getClientOriginalName(),
                        contents: $data['file']->get(),
                    ));

                    Notification::make()->success()->title(__('catalog::church_import.page.queued'))->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(fn (): string => self::latestImport()->file ?? __('catalog::church_import.page.empty'))
            ->description(fn (): ?string => self::resultMessage())
            ->records(fn (int $page, int $recordsPerPage): LengthAwarePaginator => self::invalidRows($page, $recordsPerPage))
            ->poll(fn (): ?string => self::isProcessing() ? '3s' : null)
            ->emptyStateHeading(fn (): string => self::latestImport()->output !== null
                ? __('catalog::church_import.page.no_invalid_rows')
                : self::resultMessage() ?? __('catalog::church_import.page.empty'))
            ->columns([
                TextColumn::make('row')->label(__('catalog::church_import.columns.row')),
                TextColumn::make('error')->label(__('catalog::church_import.columns.error'))->wrap(),
            ]);
    }

    private static function latestImport(): GetLatestChurchImportOutput
    {
        return app(GetLatestChurchImportUseCase::class)->execute(new VoidCommand);
    }

    private static function isProcessing(): bool
    {
        $import = self::latestImport();

        return $import->file !== null && $import->output === null && $import->error === null;
    }

    private static function resultMessage(): ?string
    {
        $import = self::latestImport();

        return match (true) {
            self::isProcessing() => __('catalog::church_import.page.processing'),
            $import->output === null => $import->error,
            default => __('catalog::church_import.summary', [
                'created' => $import->output->created,
                'updated' => $import->output->updated,
                'unchanged' => $import->output->unchanged,
                'invalid' => count($import->output->errors),
            ]),
        };
    }

    private static function invalidRows(int $page, int $recordsPerPage): LengthAwarePaginator
    {
        $rows = collect(self::latestImport()->output?->errors)
            ->map(fn (array $errors, int $row): array => ['row' => $row, 'error' => implode(' ', $errors)]);

        return new LengthAwarePaginator($rows->forPage($page, $recordsPerPage), $rows->count(), $recordsPerPage, $page);
    }
}
