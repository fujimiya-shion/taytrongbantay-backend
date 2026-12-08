<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\UseCase;

use App\Module\Identity\Application\Command\LogoutAccountCommand;
use App\Shared\Output\VoidOutput;
use App\Shared\UseCase\UseCase;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Đăng xuất web game: thu hồi token Sanctum đang dùng (US-02.04, #102).
 * Các token khác của cùng tài khoản (thiết bị khác) vẫn còn hiệu lực.
 */
final class LogoutAccountUseCase implements UseCase
{
    public function execute(LogoutAccountCommand $command): VoidOutput
    {
        $token = $command->account->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return new VoidOutput;
    }
}
