<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Strategy;

use App\Module\Identity\Application\Command\RegisterAccountCommand;
use App\Module\Identity\Application\Output\RegisterUserOutput;
use App\Module\Identity\Domain\Enum\AccountStatus;
use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Event\UserRegistered;
use App\Module\Identity\Domain\Model\User;
use App\Module\Identity\Domain\Port\Out\Persistence\UserRepositoryInterface;
use App\Shared\Security\PasswordHasher;

final class YouthRegistrationStrategy implements AccountRegistrationStrategyInterface
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
    ) {}

    public function supports(AccountType $accountType): bool
    {
        return $accountType === AccountType::Youth;
    }

    public function register(RegisterAccountCommand $command): RegisterUserOutput
    {
        $hasChurchOther = $command->churchOther !== null && $command->churchOther !== '';

        /** @var User $user */
        $user = $this->users->create([
            'name' => $command->fullName,
            'full_name' => $command->fullName,
            'email' => $command->email,
            'church_id' => $hasChurchOther ? null : $command->churchId,
            'church_other' => $hasChurchOther ? $command->churchOther : null,
            'birth_date' => $command->birthDate,
            'status' => AccountStatus::Pending,
            'password' => PasswordHasher::hash($command->password),
        ]);

        UserRegistered::dispatch($user);

        return new RegisterUserOutput($user);
    }
}
