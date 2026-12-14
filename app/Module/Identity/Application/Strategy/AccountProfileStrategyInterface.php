<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Strategy;

use App\Module\Identity\Application\Command\ChangePasswordCommand;
use App\Module\Identity\Application\Command\UpdateProfileCommand;
use App\Module\Identity\Application\Output\ProfileOutput;
use Illuminate\Foundation\Auth\User as Authenticatable;

interface AccountProfileStrategyInterface
{
    public function supports(Authenticatable $account): bool;

    public function getProfile(Authenticatable $account): ProfileOutput;

    public function updateProfile(UpdateProfileCommand $command): ProfileOutput;

    public function changePassword(ChangePasswordCommand $command): void;
}
