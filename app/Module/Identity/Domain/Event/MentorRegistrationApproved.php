<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Event;

use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Model\Mentor;

final class MentorRegistrationApproved extends RegistrationApproved
{
    public function __construct(
        public readonly Mentor $mentor,
    ) {}

    public function account(): Mentor
    {
        return $this->mentor;
    }

    public function accountType(): AccountType
    {
        return AccountType::Mentor;
    }
}
