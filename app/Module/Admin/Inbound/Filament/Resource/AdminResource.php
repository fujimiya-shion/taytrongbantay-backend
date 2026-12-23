<?php

declare(strict_types=1);

namespace App\Module\Admin\Inbound\Filament\Resource;

use App\Core\Exception\BusinessException;
use App\Module\Admin\Application\Command\DeleteAdminCommand;
use App\Module\Admin\Application\Command\RemoveAdminAvatarCommand;
use App\Module\Admin\Application\Command\UpdateAdminCommand;
use App\Module\Admin\Application\UseCase\DeleteAdminUseCase;
use App\Module\Admin\Application\UseCase\RemoveAdminAvatarUseCase;
use App\Module\Admin\Application\UseCase\UpdateAdminUseCase;
use App\Module\Admin\Domain\Model\Admin;
use App\Module\Admin\Inbound\Filament\Resource\Page\ManageAdmins;
use BackedEnum;
use BezhanSalleh\FilamentShield\Support\Utils;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;
use Spatie\Permission\Models\Role;

/**
 * Màn Tài khoản quản trị (/admin/admins): tạo / sửa / xoá mềm tài khoản bảng `admins` và gán role (guard admin).
 * Role là dữ liệu do màn Roles (Shield) quản lý; form chỉ chọn trong các role đang có.
 * Ghi dữ liệu đi qua use case (Create/Update/DeleteAdminUseCase); quyền vào màn theo AdminPolicy.
 */
class AdminResource extends Resource
{
    protected static ?string $model = Admin::class;

    protected static ?string $slug = 'admins';

    protected static ?string $modelLabel = 'administrator';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 10;

    public static function getNavigationGroup(): ?string
    {
        return __('admin::navigation.groups.accounts');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('email')
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule) => $rule->whereNull('deleted_at')),
                TextInput::make('password')
                    ->password()
                    ->revealable()
                    ->minLength(8)
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->helperText(fn (string $operation): ?string => $operation === 'edit' ? 'Leave blank to keep the current password.' : null),
                Select::make('roles')
                    ->multiple()
                    ->options(fn (): array => Role::query()
                        ->where('guard_name', 'admin')
                        ->orderBy('name')
                        ->pluck('name', 'name')
                        ->all())
                    // Chỉ super_admin được gán role super_admin; use case cũng chặn.
                    ->disableOptionWhen(fn (string $value): bool => $value === Utils::getSuperAdminName() && ! self::actorIsSuperAdmin()),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->modifyQueryUsing(fn ($query) => $query->with('roles'))
            ->columns([
                ImageColumn::make('avatar')
                    ->label(__('identity::avatar.column'))
                    ->state(fn (Admin $record): string => Filament::getUserAvatarUrl($record))
                    ->circular(),
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('email')->searchable()->sortable(),
                TextColumn::make('roles.name')->badge(),
                TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                EditAction::make()
                    ->mutateRecordDataUsing(fn (array $data, Admin $record): array => [
                        ...$data,
                        'roles' => $record->roles->pluck('name')->all(),
                    ])
                    ->using(fn (array $data, Admin $record, EditAction $action): Admin => self::guard(
                        $action,
                        fn () => app(UpdateAdminUseCase::class)->execute(new UpdateAdminCommand(
                            id: (int) $record->getKey(),
                            name: $data['name'],
                            email: $data['email'],
                            password: $data['password'] ?? null,
                            roles: array_values($data['roles'] ?? []),
                            actorId: self::actorId(),
                        ))->admin,
                    )),
                Action::make('removeAvatar')
                    ->label(__('identity::avatar.remove'))
                    ->icon(Heroicon::OutlinedPhoto)
                    ->color('danger')
                    ->visible(fn (Admin $record): bool => $record->avatar !== null)
                    ->authorize('update')
                    ->requiresConfirmation()
                    ->modalDescription(__('identity::avatar.remove_confirm'))
                    ->successNotificationTitle(__('identity::avatar.removed'))
                    ->action(function (Admin $record, Action $action): void {
                        self::guard($action, fn () => app(RemoveAdminAvatarUseCase::class)->execute(
                            new RemoveAdminAvatarCommand((int) $record->getKey(), self::actorId()),
                        ));
                        $action->success();
                    }),
                DeleteAction::make()
                    ->using(fn (Admin $record, DeleteAction $action): bool => self::guard(
                        $action,
                        function () use ($record): bool {
                            app(DeleteAdminUseCase::class)->execute(new DeleteAdminCommand((int) $record->getKey(), self::actorId()));

                            return true;
                        },
                    )),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAdmins::route('/'),
        ];
    }

    public static function actorId(): int
    {
        return (int) Filament::auth()->id();
    }

    /**
     * Chạy use case; lỗi nghiệp vụ hiện thông báo và giữ modal mở thay vì trang lỗi.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function guard(Action $action, Closure $callback): mixed
    {
        try {
            return $callback();
        } catch (BusinessException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
            $action->halt(); // ném Halt: Filament dừng action, giữ modal mở

            throw $e; // không tới được; để mọi nhánh đều kết thúc
        }
    }

    private static function actorIsSuperAdmin(): bool
    {
        $actor = Filament::auth()->user();

        return $actor instanceof Admin && $actor->hasRole(Utils::getSuperAdminName());
    }
}
