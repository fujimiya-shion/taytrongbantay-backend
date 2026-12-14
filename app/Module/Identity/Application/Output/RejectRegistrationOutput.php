<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Output;

use App\Shared\Output\BaseOutput;
use Illuminate\Contracts\Auth\Authenticatable;

final readonly class RejectRegistrationOutput extends BaseOutput
{
    public function __construct(
        public Authenticatable $account,
    ) {}
}
