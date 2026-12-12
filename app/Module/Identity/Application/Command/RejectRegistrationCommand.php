<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Command;

use App\Module\Identity\Domain\Enum\AccountType;
use App\Shared\Command\BaseCommand;

final readonly class RejectRegistrationCommand extends BaseCommand
{
    public function __construct(
        public AccountType $accountType,
        public int $accountId,
        public string $reason,
        // Id Admin (bảng admins) thực hiện từ chối.
        public ?int $reviewedBy = null,
    ) {}
}
