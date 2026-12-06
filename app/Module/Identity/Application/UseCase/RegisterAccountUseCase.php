<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\UseCase;

use App\Module\Identity\Application\Command\RegisterAccountCommand;
use App\Module\Identity\Application\Output\RegisterAccountOutput;
use App\Module\Identity\Domain\Enum\AccountStatus;
use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Event\AccountRegistered;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use App\Module\Identity\Domain\Port\Out\Persistence\MentorRepositoryInterface;
use App\Module\Identity\Domain\Port\Out\Persistence\UserRepositoryInterface;
use App\Shared\Security\PasswordHasher;
use App\Shared\UseCase\UseCase;

final class RegisterAccountUseCase implements UseCase
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly MentorRepositoryInterface $mentors,
    ) {}

    public function execute(RegisterAccountCommand $command): RegisterAccountOutput
    {
        $hasChurchOther = $command->churchOther !== null && $command->churchOther !== '';

        $attributes = [
            'full_name' => $command->fullName,
            'email' => $command->email,
            'church_id' => $hasChurchOther ? null : $command->churchId,
            'church_other' => $hasChurchOther ? $command->churchOther : null,
            'birth_date' => $command->birthDate,
            'status' => AccountStatus::Pending,
            'password' => PasswordHasher::hash($command->password),
        ];

        /** @var User|Mentor $account */
        $account = match ($command->accountType) {
            AccountType::Youth => $this->users->create([
                ...$attributes,
                'name' => $command->fullName,
            ]),
            AccountType::Achd => $this->mentors->create($attributes),
        };

        AccountRegistered::dispatch($account, $command->accountType);

        return new RegisterAccountOutput($account, $command->accountType);
    }
}
