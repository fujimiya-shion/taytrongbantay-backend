<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Strategy;

use App\Module\Identity\Application\Command\ChangePasswordCommand;
use App\Module\Identity\Application\Command\UpdateProfileCommand;
use App\Module\Identity\Application\Output\MentorProfileOutput;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Port\Out\Persistence\MentorRepositoryInterface;
use App\Shared\Security\PasswordHasher;
use Illuminate\Foundation\Auth\User as Authenticatable;

final class MentorProfileStrategy implements AccountProfileStrategyInterface
{
    public function __construct(
        private readonly MentorRepositoryInterface $mentors,
    ) {}

    public function supports(Authenticatable $account): bool
    {
        return $account instanceof Mentor;
    }

    public function getProfile(Authenticatable $account): MentorProfileOutput
    {
        /** @var Mentor $mentor */
        $mentor = $this->mentors->findById($account->getKey());

        return new MentorProfileOutput($mentor);
    }

    public function updateProfile(UpdateProfileCommand $command): MentorProfileOutput
    {
        $hasChurchOther = $command->churchOther !== null && $command->churchOther !== '';

        /** @var Mentor $mentor */
        $mentor = $this->mentors->update($command->account->getKey(), [
            'full_name' => $command->fullName,
            'church_id' => $hasChurchOther ? null : $command->churchId,
            'church_other' => $hasChurchOther ? $command->churchOther : null,
            'birth_date' => $command->birthDate,
        ]);

        return new MentorProfileOutput($mentor);
    }

    public function changePassword(ChangePasswordCommand $command): void
    {
        $this->mentors->update($command->account->getKey(), [
            'password' => PasswordHasher::hash($command->newPassword),
        ]);
    }
}
