<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Strategy;

use App\Module\Identity\Application\Command\ResendVerificationEmailCommand;
use App\Module\Identity\Application\Command\VerifyEmailCommand;
use App\Module\Identity\Application\Output\VerifyEmailOutput;
use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Exception\InvalidVerificationLinkException;
use App\Module\Identity\Domain\Exception\VerificationLinkExpiredException;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Port\Out\Notification\EmailVerificationNotifierInterface;
use App\Module\Identity\Domain\Port\Out\Persistence\MentorRepositoryInterface;
use Illuminate\Support\Carbon;

final class MentorEmailVerificationStrategy implements EmailVerificationStrategyInterface
{
    public function __construct(
        private readonly MentorRepositoryInterface $mentors,
        private readonly EmailVerificationNotifierInterface $notifier,
    ) {}

    public function supports(AccountType $accountType): bool
    {
        return $accountType === AccountType::Mentor;
    }

    public function verify(VerifyEmailCommand $command): VerifyEmailOutput
    {
        $mentor = $this->mentors->findById($command->accountId);

        if (! $mentor instanceof Mentor || ! hash_equals(sha1((string) $mentor->email), $command->hash)) {
            throw new InvalidVerificationLinkException;
        }

        // Đã xác thực rồi thì mở lại link (kể cả link đã hết hạn) vẫn báo thành công.
        if ($mentor->email_verified_at !== null) {
            return new VerifyEmailOutput($mentor, alreadyVerified: true);
        }

        if ($command->linkExpired) {
            throw new VerificationLinkExpiredException;
        }

        $mentor = $this->mentors->update((int) $mentor->getKey(), ['email_verified_at' => Carbon::now()]);

        return new VerifyEmailOutput($mentor, alreadyVerified: false);
    }

    public function resend(ResendVerificationEmailCommand $command): void
    {
        $mentor = $this->mentors->findByEmail($command->email);

        if ($mentor !== null && $mentor->email_verified_at === null) {
            $this->notifier->sendVerificationLink(AccountType::Mentor, $mentor);
        }
    }
}
