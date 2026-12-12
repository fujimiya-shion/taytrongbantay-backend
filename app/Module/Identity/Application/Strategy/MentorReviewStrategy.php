<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Strategy;

use App\Module\Identity\Domain\Enum\AccountStatus;
use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Event\MentorRegistrationApproved;
use App\Module\Identity\Domain\Event\RegistrationApproved;
use App\Module\Identity\Domain\Exception\RegistrationNotPendingException;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Port\Out\Persistence\MentorRepositoryInterface;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Carbon;
use RuntimeException;

final class MentorReviewStrategy implements AccountReviewStrategyInterface
{
    public function __construct(
        private readonly MentorRepositoryInterface $mentors,
    ) {}

    public function supports(AccountType $accountType): bool
    {
        return $accountType === AccountType::Mentor;
    }

    public function findPending(int $id): Mentor
    {
        $mentor = $this->mentors->findForUpdate($id);

        if ($mentor === null) {
            throw (new ModelNotFoundException)->setModel(Mentor::class, [$id]);
        }

        if ($mentor->status !== AccountStatus::Pending) {
            throw new RegistrationNotPendingException($mentor->status);
        }

        return $mentor;
    }

    public function markReviewed(Authenticatable $account, array $review): Mentor
    {
        /** @var Mentor $mentor */
        $mentor = $this->mentors->update((int) $account->getAuthIdentifier(), $review);

        return $mentor;
    }

    public function emailExists(string $email): bool
    {
        return $this->mentors->findByEmail($email) !== null;
    }

    public function createFrom(Authenticatable $source, array $review): Mentor
    {
        return $this->mentors->createTransferred([
            'full_name' => $source->full_name,
            'email' => $source->email,
            // Đã là chuỗi băm: cast 'hashed' của model không băm lại.
            'password' => $source->password,
            'church_id' => $source->church_id,
            'church_other' => $source->church_other,
            'birth_date' => $source->birth_date,
            'email_verified_at' => $source->email_verified_at,
            ...$review,
        ], $source->created_at ?? Carbon::now());
    }

    public function remove(Authenticatable $account): void
    {
        $id = (int) $account->getAuthIdentifier();

        if (! $this->mentors->delete($id)) {
            throw new RuntimeException("Could not delete mentor #{$id} before changing its account type");
        }
    }

    public function approvedEvent(Authenticatable $account): RegistrationApproved
    {
        /** @var Mentor $account */
        return new MentorRegistrationApproved($account);
    }
}
