<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Strategy;

use App\Module\Identity\Application\Command\ResendVerificationEmailCommand;
use App\Module\Identity\Application\Command\VerifyEmailCommand;
use App\Module\Identity\Application\Output\VerifyEmailOutput;
use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Exception\InvalidVerificationLinkException;
use App\Module\Identity\Domain\Exception\VerificationLinkExpiredException;

/**
 * Xác thực / gửi lại email xác thực theo từng loại tài khoản (#98), cùng cách với AccountRegistrationStrategyInterface.
 */
interface EmailVerificationStrategyInterface
{
    public function supports(AccountType $accountType): bool;

    /**
     * @throws InvalidVerificationLinkException không có tài khoản hoặc hash email không khớp
     * @throws VerificationLinkExpiredException link quá hạn và email chưa được xác thực
     */
    public function verify(VerifyEmailCommand $command): VerifyEmailOutput;

    /**
     * Gửi lại link nếu tài khoản tồn tại và chưa xác thực; ngược lại không làm gì (không lộ email).
     */
    public function resend(ResendVerificationEmailCommand $command): void;
}
