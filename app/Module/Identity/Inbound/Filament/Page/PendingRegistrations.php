<?php

declare(strict_types=1);

namespace App\Module\Identity\Inbound\Filament\Page;

use App\Core\Exception\BusinessException;
use App\Core\Support\Criteria\QueryCriteria;
use App\Module\Identity\Application\Command\ApproveRegistrationCommand;
use App\Module\Identity\Application\Command\GetPendingRegistrationListCommand;
use App\Module\Identity\Application\Command\RejectRegistrationCommand;
use App\Module\Identity\Application\UseCase\ApproveRegistrationUseCase;
use App\Module\Identity\Application\UseCase\GetPendingRegistrationListUseCase;
use App\Module\Identity\Application\UseCase\RejectRegistrationUseCase;
use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Model\PendingRegistration;
use App\Module\Identity\Inbound\Filament\Dto\PendingRegistrationQueryParams;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

/**
 * Màn "Đăng ký chờ duyệt" (#101, US-02.03 #35): danh sách chung Thiếu niên + ACHD đang Pending, lọc theo loại,
 * Hội thánh, ngày đăng ký; Duyệt (giữ / đổi loại) và Từ chối (bắt buộc lý do).
 *
 * Đi đúng flow của module (AGENTS.md §5), page đóng vai controller:
 * - Đọc: trạng thái bảng → `PendingRegistrationQueryParams` → `QueryCriteria` → `GetPendingRegistrationListUseCase`
 *   → `PendingRegistrationRepositoryInterface`. Bảng dùng `records()` (dữ liệu tự cung cấp), không query Eloquent.
 * - Ghi: mỗi action gọi đúng một use case của #100 (`ApproveRegistrationUseCase` / `RejectRegistrationUseCase`).
 *
 * Quyền: permission Shield của page (sinh khi chạy `db:seed`), kiểm tra cả khi mở trang lẫn khi chạy action.
 * Chưa có duyệt hàng loạt: chờ quyết định DEC-04 (#15).
 */
final class PendingRegistrations extends Page implements HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static ?int $navigationSort = 20;

    protected static ?string $slug = 'pending-registrations';

    /** Cột được sắp xếp (khớp `sortable()` của bảng). */
    private const SORTABLE = ['created_at', 'full_name'];

    public static function getNavigationLabel(): string
    {
        return __('identity::pending_registrations.navigation_label');
    }

    public static function getNavigationGroup(): ?string
    {
        // Nhóm menu do panel /admin (module Admin) quy định.
        return __('admin::navigation.groups.accounts');
    }

    public static function getNavigationBadge(): ?string
    {
        $total = app(GetPendingRegistrationListUseCase::class)
            ->execute(new GetPendingRegistrationListCommand(QueryCriteria::make()->perPage(1)))
            ->paginator
            ->total();

        return $total > 0 ? (string) $total : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    public function getTitle(): string
    {
        return __('identity::pending_registrations.title');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (
                ?string $search,
                ?string $sortColumn,
                ?string $sortDirection,
                array $filters,
                int $page,
                int $recordsPerPage,
                GetPendingRegistrationListUseCase $useCase,
            ): LengthAwarePaginator => self::loadRecords(
                $useCase,
                PendingRegistrationQueryParams::fromArray([
                    'search' => $search,
                    'accountType' => $filters['account_type']['value'] ?? null,
                    'church' => $filters['church']['church'] ?? null,
                    'fromDate' => $filters['created_at']['created_from'] ?? null,
                    'toDate' => $filters['created_at']['created_until'] ?? null,
                    'orderBy' => $sortColumn ?? 'created_at',
                    'orderDirection' => $sortColumn === null ? 'asc' : ($sortDirection ?? 'asc'),
                    'page' => $page,
                    'perPage' => $recordsPerPage,
                ]),
            ))
            ->searchable()
            ->poll('30s')
            ->emptyStateHeading(__('identity::pending_registrations.empty'))
            ->columns([
                TextColumn::make('full_name')
                    ->label(__('identity::pending_registrations.columns.full_name'))
                    ->sortable(),
                TextColumn::make('email')
                    ->label(__('identity::pending_registrations.columns.email'))
                    ->copyable(),
                TextColumn::make('account_type')
                    ->label(__('identity::pending_registrations.columns.account_type'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => self::accountTypeLabel(AccountType::from($state)))
                    ->color(fn (string $state): string => $state === AccountType::Mentor->value ? 'info' : 'gray'),
                TextColumn::make('church')
                    ->label(__('identity::pending_registrations.columns.church'))
                    ->wrap(),
                TextColumn::make('birth_date')
                    ->label(__('identity::pending_registrations.columns.birth_date'))
                    ->date('d/m/Y'),
                IconColumn::make('email_verified')
                    ->label(__('identity::pending_registrations.columns.email_verified'))
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label(__('identity::pending_registrations.columns.created_at'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('account_type')
                    ->label(__('identity::pending_registrations.filters.account_type'))
                    ->options(self::accountTypeOptions()),
                Filter::make('church')
                    ->schema([
                        TextInput::make('church')
                            ->label(__('identity::pending_registrations.filters.church'))
                            ->placeholder(__('identity::pending_registrations.filters.church_placeholder')),
                    ]),
                Filter::make('created_at')
                    ->schema([
                        DatePicker::make('created_from')
                            ->label(__('identity::pending_registrations.filters.created_from')),
                        DatePicker::make('created_until')
                            ->label(__('identity::pending_registrations.filters.created_until')),
                    ]),
            ])
            ->recordActions([
                $this->approveAction(),
                $this->rejectAction(),
            ]);
    }

    private static function loadRecords(GetPendingRegistrationListUseCase $useCase, PendingRegistrationQueryParams $params): LengthAwarePaginator
    {
        $criteria = $params->toCriteria(allowedSorts: self::SORTABLE);
        $paginator = $useCase->execute(new GetPendingRegistrationListCommand($criteria))->paginator;

        // Bảng dữ liệu tự cung cấp nhận mảng, khoá theo `key` để action tìm đúng dòng.
        return $paginator->setCollection(
            $paginator->getCollection()
                ->map(fn (PendingRegistration $registration): array => self::toRow($registration))
                ->keyBy('key'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private static function toRow(PendingRegistration $registration): array
    {
        return [
            'key' => $registration->key,
            'account_type' => $registration->account_type->value,
            'account_id' => $registration->account_id,
            'full_name' => $registration->full_name,
            'email' => $registration->email,
            'church' => filled($registration->church_other)
                ? $registration->church_other
                : ($registration->church_id !== null
                    ? __('identity::pending_registrations.columns.church_id', ['id' => $registration->church_id])
                    : null),
            'birth_date' => $registration->birth_date?->toDateString(),
            'email_verified' => $registration->email_verified_at !== null,
            'created_at' => $registration->created_at?->toDateTimeString(),
        ];
    }

    private function approveAction(): Action
    {
        return Action::make('approve')
            ->label(__('identity::pending_registrations.actions.approve.label'))
            ->icon(Heroicon::OutlinedCheck)
            ->color('success')
            ->authorize(fn (): bool => self::canAccess())
            ->modalHeading(fn (array $record): string => __(
                'identity::pending_registrations.actions.approve.heading',
                ['name' => $record['full_name']],
            ))
            ->modalSubmitActionLabel(__('identity::pending_registrations.actions.approve.submit'))
            ->fillForm(fn (array $record): array => ['approve_as' => $record['account_type'], 'parental_consent' => false])
            ->schema([
                Select::make('approve_as')
                    ->label(__('identity::pending_registrations.actions.approve.approve_as'))
                    ->helperText(__('identity::pending_registrations.actions.approve.approve_as_help'))
                    ->options(self::accountTypeOptions())
                    ->required()
                    ->selectablePlaceholder(false)
                    ->native(false)
                    ->live(),
                // Thiếu xác nhận với Thiếu niên chưa đủ tuổi thì use case chặn và hiện lý do (#41 AC1).
                Checkbox::make('parental_consent')
                    ->label(__('identity::pending_registrations.actions.approve.parental_consent'))
                    ->helperText(__('identity::pending_registrations.actions.approve.parental_consent_help', [
                        'age' => (int) config('identity.parental_consent.adult_age'),
                    ]))
                    ->visible(fn (Get $get, array $record): bool => $get('approve_as') === AccountType::Youth->value
                        && ApproveRegistrationUseCase::needsParentalConsent(
                            $record['birth_date'] === null ? null : Carbon::parse($record['birth_date']),
                        )),
            ])
            ->action(function (array $record, array $data, ApproveRegistrationUseCase $useCase): void {
                $approveAs = AccountType::from($data['approve_as']);

                $this->runReview(
                    fn () => $useCase->execute(new ApproveRegistrationCommand(
                        accountType: AccountType::from($record['account_type']),
                        accountId: (int) $record['account_id'],
                        approveAs: $approveAs,
                        reviewedBy: self::adminId(),
                        parentalConsentConfirmed: (bool) ($data['parental_consent'] ?? false),
                    )),
                    __('identity::pending_registrations.actions.approve.success', [
                        'name' => $record['full_name'],
                        'type' => self::accountTypeLabel($approveAs),
                    ]),
                );
            });
    }

    private function rejectAction(): Action
    {
        return Action::make('reject')
            ->label(__('identity::pending_registrations.actions.reject.label'))
            ->icon(Heroicon::OutlinedXMark)
            ->color('danger')
            ->authorize(fn (): bool => self::canAccess())
            ->modalHeading(fn (array $record): string => __(
                'identity::pending_registrations.actions.reject.heading',
                ['name' => $record['full_name']],
            ))
            ->modalSubmitActionLabel(__('identity::pending_registrations.actions.reject.submit'))
            ->schema([
                Textarea::make('reason')
                    ->label(__('identity::pending_registrations.actions.reject.reason'))
                    ->helperText(__('identity::pending_registrations.actions.reject.reason_help'))
                    ->required()
                    ->maxLength(1000)
                    ->rows(4),
            ])
            ->action(function (array $record, array $data, RejectRegistrationUseCase $useCase): void {
                $this->runReview(
                    fn () => $useCase->execute(new RejectRegistrationCommand(
                        accountType: AccountType::from($record['account_type']),
                        accountId: (int) $record['account_id'],
                        reason: (string) $data['reason'],
                        reviewedBy: self::adminId(),
                    )),
                    __('identity::pending_registrations.actions.reject.success', ['name' => $record['full_name']]),
                );
            });
    }

    /**
     * Gọi use case rồi báo kết quả. Lỗi nghiệp vụ (đã được Admin khác xử lý, trùng email ở loại đích, thiếu lý do)
     * hiện thành thông báo thay vì trang lỗi; lỗi khác vẫn ném ra.
     */
    private function runReview(callable $review, string $successMessage): void
    {
        try {
            $review();
        } catch (BusinessException $exception) {
            $this->refreshRecords();

            Notification::make()
                ->danger()
                ->title(__('identity::pending_registrations.actions.failed'))
                ->body($exception->getMessage())
                ->send();

            return;
        }

        $this->refreshRecords();
        Notification::make()->success()->title($successMessage)->send();
    }

    /**
     * Bảng dữ liệu tự cung cấp giữ danh sách đã tải trong suốt request (Filament tải trước để tìm dòng của action):
     * xoá đi để lần render sau gọi lại use case và không còn dòng vừa duyệt / từ chối.
     */
    private function refreshRecords(): void
    {
        $this->cachedTableRecords = null;
    }

    /**
     * @return array<string, string>
     */
    private static function accountTypeOptions(): array
    {
        $options = [];

        foreach (AccountType::cases() as $type) {
            $options[$type->value] = self::accountTypeLabel($type);
        }

        return $options;
    }

    private static function accountTypeLabel(AccountType $type): string
    {
        return __('identity::registration_review.account_types.'.$type->value);
    }

    private static function adminId(): ?int
    {
        $id = Filament::auth()->id();

        return $id === null ? null : (int) $id;
    }
}
