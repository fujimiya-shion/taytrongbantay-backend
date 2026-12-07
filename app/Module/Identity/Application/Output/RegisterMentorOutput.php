<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Output;

use App\Module\Identity\Domain\Model\Mentor;

final readonly class RegisterMentorOutput extends RegisterAccountOutput
{
    public function __construct(
        public Mentor $mentor,
    ) {}
}
