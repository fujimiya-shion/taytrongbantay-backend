<?php

declare(strict_types=1);

namespace App\Module\Admin\Application\Output;

use App\Module\Admin\Domain\Model\Admin;
use App\Shared\Output\BaseOutput;

final readonly class CreateAdminOutput extends BaseOutput
{
    public function __construct(public Admin $admin) {}
}
