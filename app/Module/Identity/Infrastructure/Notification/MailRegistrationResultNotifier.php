<?php

declare(strict_types=1);

namespace App\Module\Identity\Infrastructure\Notification;

use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use App\Module\Identity\Domain\Port\Out\Notification\RegistrationResultNotifierInterface;

final class MailRegistrationResultNotifier implements RegistrationResultNotifierInterface
{
    public function sendApproved(User|Mentor $account): void
    {
        $accountType = $account instanceof User ? AccountType::Youth : AccountType::Mentor;

        $account->notify(RegistrationResultNotification::approved($accountType));
    }

    public function sendRejected(User|Mentor $account, string $reason): void
    {
        $account->notify(RegistrationResultNotification::rejected($reason));
    }
}
