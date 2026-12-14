<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Strategy;

use App\Module\Identity\Application\Command\LoginAccountCommand;
use App\Module\Identity\Application\Command\LogoutAccountCommand;
use App\Module\Identity\Application\Output\LoginAccountOutput;
use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Exception\AccountNotActiveException;
use App\Module\Identity\Domain\Exception\InvalidCredentialsException;

/**
 * Đăng nhập / đăng xuất web game theo từng loại tài khoản (#102), cùng cách với AccountRegistrationStrategyInterface.
 */
interface AccountAuthenticationStrategyInterface
{
    public function supports(AccountType $accountType): bool;

    /**
     * @throws InvalidCredentialsException sai email hoặc mật khẩu
     * @throws AccountNotActiveException mật khẩu đúng nhưng tài khoản chưa Active
     */
    public function login(LoginAccountCommand $command): LoginAccountOutput;

    /**
     * Thu hồi token đang dùng; token trên thiết bị khác giữ nguyên.
     */
    public function logout(LogoutAccountCommand $command): void;
}
