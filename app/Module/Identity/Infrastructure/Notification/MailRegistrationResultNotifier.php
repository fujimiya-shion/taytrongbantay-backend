<?php

declare(strict_types=1);

namespace App\Module\Identity\Infrastructure\Notification;

use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Port\Out\Notification\RegistrationResultNotifierInterface;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Notification;

final class MailRegistrationResultNotifier implements RegistrationResultNotifierInterface
{
    public function sendApproved(AccountType $accountType, Authenticatable $account): void
    {
        Notification::send($account, new RegistrationApprovedNotification($accountType));
    }

    public function sendRejected(Authenticatable $account, string $reason): void
    {
        Notification::send($account, new RegistrationRejectedNotification($reason));
    }
}
