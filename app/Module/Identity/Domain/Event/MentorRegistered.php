<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Event;

use App\Module\Identity\Domain\Model\Mentor;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class MentorRegistered
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Mentor $mentor,
    ) {}
}
