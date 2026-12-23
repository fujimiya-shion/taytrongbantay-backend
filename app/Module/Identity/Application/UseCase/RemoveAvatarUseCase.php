<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\UseCase;

use App\Module\Identity\Application\Command\RemoveAvatarCommand;
use App\Module\Identity\Application\Output\RemoveAvatarOutput;
use App\Module\Identity\Application\Strategy\AccountAvatarStrategyInterface;
use App\Module\Identity\Domain\Exception\UnsupportedAccountTypeException;
use App\Shared\Storage\MediaStorageInterface;
use App\Shared\UseCase\UseCase;

/**
 * Gỡ ảnh đại diện (chủ tài khoản tự gỡ, hoặc Admin gỡ ảnh không phù hợp). Chưa có ảnh thì không làm gì.
 * Quyền gỡ ảnh của người khác do nơi gọi kiểm tra.
 */
final class RemoveAvatarUseCase implements UseCase
{
    /**
     * @param  iterable<AccountAvatarStrategyInterface>  $strategies
     */
    public function __construct(
        private readonly iterable $strategies,
        private readonly MediaStorageInterface $media,
    ) {}

    public function execute(RemoveAvatarCommand $command): RemoveAvatarOutput
    {
        foreach ($this->strategies as $strategy) {
            if (! $strategy->supports($command->account)) {
                continue;
            }

            $oldPath = $strategy->currentPath($command->account);

            // Xoá file trước: lỗi storage thì báo lỗi để thử lại, tránh ảnh không phù hợp vẫn còn mở được.
            if ($oldPath !== null) {
                $this->media->delete($oldPath);
            }

            return new RemoveAvatarOutput($strategy->savePath($command->account, null));
        }

        throw new UnsupportedAccountTypeException($command->account::class);
    }
}
