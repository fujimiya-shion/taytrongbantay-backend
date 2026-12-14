<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Command;

use App\Shared\Command\BaseCommand;
use Illuminate\Foundation\Auth\User as Authenticatable;

final readonly class UpdateProfileCommand extends BaseCommand
{
    public function __construct(
        public Authenticatable $account,
        public string $fullName,
        public ?int $churchId,
        public ?string $churchOther,
        public string $birthDate,
    ) {}
}
