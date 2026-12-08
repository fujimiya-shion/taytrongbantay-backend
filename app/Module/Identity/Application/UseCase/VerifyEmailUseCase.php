<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\UseCase;

use App\Module\Identity\Application\Command\VerifyEmailCommand;
use App\Module\Identity\Application\Output\VerifyEmailOutput;
use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Exception\InvalidVerificationLinkException;
use App\Module\Identity\Domain\Exception\VerificationLinkExpiredException;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use App\Module\Identity\Domain\Port\Out\Persistence\MentorRepositoryInterface;
use App\Module\Identity\Domain\Port\Out\Persistence\UserRepositoryInterface;
use App\Shared\UseCase\UseCase;
use Illuminate\Support\Carbon;

/**
 * Xác thực email qua link đã ký (US-02.02 #34, task #98).
 * Chữ ký của link do VerifyEmailRequest kiểm tra; use case kiểm tra tài khoản, hash email và hạn link.
 */
final class VerifyEmailUseCase implements UseCase
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly MentorRepositoryInterface $mentors,
    ) {}

    public function execute(VerifyEmailCommand $command): VerifyEmailOutput
    {
        $account = match ($command->accountType) {
            AccountType::Youth => $this->users->findById($command->accountId),
            AccountType::Mentor => $this->mentors->findById($command->accountId),
        };

        if (! ($account instanceof User || $account instanceof Mentor)
            || ! hash_equals(sha1((string) $account->email), $command->hash)) {
            throw new InvalidVerificationLinkException;
        }

        // Đã xác thực rồi thì mở lại link (kể cả link đã hết hạn) vẫn báo thành công.
        if ($account->email_verified_at !== null) {
            return new VerifyEmailOutput($account, alreadyVerified: true);
        }

        if ($command->linkExpired) {
            throw new VerificationLinkExpiredException;
        }

        $repository = $account instanceof User ? $this->users : $this->mentors;
        /** @var User|Mentor $account */
        $account = $repository->update((int) $account->getKey(), ['email_verified_at' => Carbon::now()]);

        return new VerifyEmailOutput($account, alreadyVerified: false);
    }
}
