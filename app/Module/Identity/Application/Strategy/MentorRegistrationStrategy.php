<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Strategy;

use App\Module\Identity\Application\Command\RegisterAccountCommand;
use App\Module\Identity\Application\Output\RegisterMentorOutput;
use App\Module\Identity\Domain\Enum\AccountStatus;
use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Event\MentorRegistered;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Port\Out\Persistence\MentorRepositoryInterface;
use App\Shared\Security\PasswordHasher;

final class MentorRegistrationStrategy implements AccountRegistrationStrategyInterface
{
    public function __construct(
        private readonly MentorRepositoryInterface $mentors,
    ) {}

    public function supports(AccountType $accountType): bool
    {
        return $accountType === AccountType::Mentor;
    }

    public function register(RegisterAccountCommand $command): RegisterMentorOutput
    {
        $hasChurchOther = $command->churchOther !== null && $command->churchOther !== '';

        /** @var Mentor $mentor */
        $mentor = $this->mentors->create([
            'full_name' => $command->fullName,
            'email' => $command->email,
            'church_id' => $hasChurchOther ? null : $command->churchId,
            'church_other' => $hasChurchOther ? $command->churchOther : null,
            'birth_date' => $command->birthDate,
            'status' => AccountStatus::Pending,
            'password' => PasswordHasher::hash($command->password),
        ]);

        MentorRegistered::dispatch($mentor);

        return new RegisterMentorOutput($mentor);
    }
}
