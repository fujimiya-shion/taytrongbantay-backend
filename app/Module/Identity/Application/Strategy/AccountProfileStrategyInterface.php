<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Strategy;

use App\Module\Identity\Application\Command\ChangePasswordCommand;
use App\Module\Identity\Application\Command\UpdateProfileCommand;
use App\Module\Identity\Application\Output\ProfileOutput;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;

interface AccountProfileStrategyInterface
{
    public function supports(User|Mentor $account): bool;

    public function getProfile(User|Mentor $account): ProfileOutput;

    public function updateProfile(UpdateProfileCommand $command): ProfileOutput;

    public function changePassword(ChangePasswordCommand $command): void;
}
