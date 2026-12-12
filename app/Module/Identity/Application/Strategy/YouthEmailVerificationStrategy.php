<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Strategy;

use App\Module\Identity\Application\Command\ResendVerificationEmailCommand;
use App\Module\Identity\Application\Command\VerifyEmailCommand;
use App\Module\Identity\Application\Output\VerifyEmailOutput;
use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Exception\InvalidVerificationLinkException;
use App\Module\Identity\Domain\Exception\VerificationLinkExpiredException;
use App\Module\Identity\Domain\Model\User;
use App\Module\Identity\Domain\Port\Out\Notification\EmailVerificationNotifierInterface;
use App\Module\Identity\Domain\Port\Out\Persistence\UserRepositoryInterface;
use Illuminate\Support\Carbon;

final class YouthEmailVerificationStrategy implements EmailVerificationStrategyInterface
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly EmailVerificationNotifierInterface $notifier,
    ) {}

    public function supports(AccountType $accountType): bool
    {
        return $accountType === AccountType::Youth;
    }

    public function verify(VerifyEmailCommand $command): VerifyEmailOutput
    {
        $user = $this->users->findById($command->accountId);

        if (! $user instanceof User || ! hash_equals(sha1((string) $user->email), $command->hash)) {
            throw new InvalidVerificationLinkException;
        }

        // Đã xác thực rồi thì mở lại link (kể cả link đã hết hạn) vẫn báo thành công.
        if ($user->email_verified_at !== null) {
            return new VerifyEmailOutput($user, alreadyVerified: true);
        }

        if ($command->linkExpired) {
            throw new VerificationLinkExpiredException;
        }

        $user = $this->users->update((int) $user->getKey(), ['email_verified_at' => Carbon::now()]);

        return new VerifyEmailOutput($user, alreadyVerified: false);
    }

    public function resend(ResendVerificationEmailCommand $command): void
    {
        $user = $this->users->findByEmail($command->email);

        if ($user !== null && $user->email_verified_at === null) {
            $this->notifier->sendVerificationLink(AccountType::Youth, $user);
        }
    }
}
