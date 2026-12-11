<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Output;

use App\Module\Identity\Domain\Model\Mentor;

final readonly class LoginMentorOutput extends LoginAccountOutput
{
    public function __construct(
        public Mentor $mentor,
        public string $token,
    ) {}
}
