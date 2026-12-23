<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\UseCase;

use App\Module\Identity\Application\Command\UpdateAvatarCommand;
use App\Module\Identity\Application\Output\UpdateAvatarOutput;
use App\Module\Identity\Application\Strategy\AccountAvatarStrategyInterface;
use App\Module\Identity\Domain\Exception\UnsupportedAccountTypeException;
use App\Module\Identity\Domain\Port\Out\Image\AvatarImageProcessorInterface;
use App\Shared\Storage\MediaStorageInterface;
use App\Shared\UseCase\UseCase;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;
use Throwable;

/**
 * Đặt ảnh đại diện cho mọi loại tài khoản (US-02.14 #212): thu nhỏ, lưu lên media disk, xoá file cũ.
 */
final class UpdateAvatarUseCase implements UseCase
{
    /**
     * @param  iterable<AccountAvatarStrategyInterface>  $strategies
     */
    public function __construct(
        private readonly iterable $strategies,
        private readonly AvatarImageProcessorInterface $images,
        private readonly MediaStorageInterface $media,
    ) {}

    public function execute(UpdateAvatarCommand $command): UpdateAvatarOutput
    {
        foreach ($this->strategies as $strategy) {
            if ($strategy->supports($command->account)) {
                return new UpdateAvatarOutput($this->replace($strategy, $command));
            }
        }

        throw new UnsupportedAccountTypeException($command->account::class);
    }

    private function replace(AccountAvatarStrategyInterface $strategy, UpdateAvatarCommand $command): Authenticatable
    {
        $image = $this->images->toAvatar($command->image);
        $oldPath = $strategy->currentPath($command->account);

        // Tên file mới mỗi lần: CDN / trình duyệt không hiện lại ảnh cũ đã cache, và không đoán được từ id tài khoản.
        $path = MediaStorageInterface::PUBLIC_PREFIX.'avatars/'.Str::uuid()->toString().'.webp';
        $this->media->put($path, $image);

        try {
            $account = $strategy->savePath($command->account, $path);
        } catch (Throwable $exception) {
            $this->media->delete($path);

            throw $exception;
        }

        if ($oldPath !== null) {
            // Ảnh mới đã lưu xong: xoá file cũ lỗi thì chỉ ghi log, không báo lỗi cho người dùng.
            rescue(fn () => $this->media->delete($oldPath));
        }

        return $account;
    }
}
