<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Strategy;

use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Lưu `avatar` cho từng loại tài khoản. Module khác có loại tài khoản riêng (Admin) thì cài interface này
 * và gắn tag `identity.avatar.strategies`, dùng lại nguyên use case Update / RemoveAvatar.
 */
interface AccountAvatarStrategyInterface
{
    public function supports(Authenticatable $account): bool;

    /** Đọc lại từ DB, không tin model đang giữ trong session / request. */
    public function currentPath(Authenticatable $account): ?string;

    public function savePath(Authenticatable $account, ?string $path): Authenticatable;
}
