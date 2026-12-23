<?php

declare(strict_types=1);

namespace App\Module\Identity\Inbound\Filament\Page;

use App\Core\Exception\BusinessException;
use App\Module\Identity\Application\Command\RemoveAvatarCommand;
use App\Module\Identity\Application\Command\UpdateAvatarCommand;
use App\Module\Identity\Application\UseCase\RemoveAvatarUseCase;
use App\Module\Identity\Application\UseCase\UpdateAvatarUseCase;
use Filament\Actions\Action;
use Filament\Auth\Pages\EditProfile;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Image;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

/**
 * Trang hồ sơ dùng chung cho /admin và /mentor (#214): tài khoản tự đổi / gỡ ảnh đại diện của mình.
 * Chỉ có ảnh đại diện: tên, email, mật khẩu không sửa ở đây (tài khoản quản trị sửa trong màn Administrators).
 * Đăng ký bằng `->profile(...)` trong PanelProvider nên không cần permission Shield.
 */
class AccountAvatar extends EditProfile
{
    public static function getLabel(): string
    {
        return __('identity::avatar.title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Image::make(
                fn (): string => Filament::getUserAvatarUrl($this->getUser()),
                __('identity::avatar.current'),
            )->imageSize('8rem'),
            FileUpload::make('avatar')
                ->label(__('identity::avatar.upload'))
                ->helperText(__('identity::avatar.help'))
                ->avatar()
                // avatar() chỉ nhận ảnh đã vuông sẵn; bỏ luật đó vì use case tự cắt vuông.
                ->imageAspectRatio(null)
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->maxSize(2048)
                // Không để Filament tự lưu file: use case thu nhỏ rồi lưu lên media disk.
                ->storeFiles(false)
                ->required(),
        ]);
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('removeAvatar')
                ->label(__('identity::avatar.remove'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->visible(fn (): bool => $this->getUser()->avatar !== null)
                ->requiresConfirmation()
                ->modalDescription(__('identity::avatar.remove_confirm'))
                ->action(function (RemoveAvatarUseCase $useCase): void {
                    $useCase->execute(new RemoveAvatarCommand($this->getUser()));

                    Notification::make()->success()->title(__('identity::avatar.removed'))->send();
                    $this->redirect($this->getRedirectUrl());
                }),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return [];
    }

    protected function handleRecordUpdate(Model $record, #[SensitiveParameter] array $data): Model
    {
        try {
            return app(UpdateAvatarUseCase::class)
                ->execute(new UpdateAvatarCommand($record, $data['avatar']->get()))
                ->account;
        } catch (BusinessException $exception) {
            throw ValidationException::withMessages(['data.avatar' => $exception->getMessage()]);
        }
    }

    /** Tải lại trang để ảnh trên menu người dùng đổi theo. */
    protected function getRedirectUrl(): string
    {
        return (string) Filament::getProfileUrl();
    }
}
