<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Strategy;

use App\Module\Identity\Domain\Enum\AccountStatus;
use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Event\RegistrationApproved;
use App\Module\Identity\Domain\Event\UserRegistrationApproved;
use App\Module\Identity\Domain\Exception\RegistrationNotPendingException;
use App\Module\Identity\Domain\Model\User;
use App\Module\Identity\Domain\Port\Out\Persistence\UserRepositoryInterface;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Carbon;
use RuntimeException;

final class YouthReviewStrategy implements AccountReviewStrategyInterface
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
    ) {}

    public function supports(AccountType $accountType): bool
    {
        return $accountType === AccountType::Youth;
    }

    public function findPending(int $id): User
    {
        $user = $this->users->findForUpdate($id);

        if ($user === null) {
            throw (new ModelNotFoundException)->setModel(User::class, [$id]);
        }

        if ($user->status !== AccountStatus::Pending) {
            throw new RegistrationNotPendingException($user->status);
        }

        return $user;
    }

    public function markReviewed(Authenticatable $account, array $review): User
    {
        /** @var User $user */
        $user = $this->users->update((int) $account->getAuthIdentifier(), $review);

        return $user;
    }

    public function emailExists(string $email): bool
    {
        return $this->users->findByEmail($email) !== null;
    }

    public function createFrom(Authenticatable $source, array $review): User
    {
        return $this->users->createTransferred([
            // users còn cột name (mặc định của Laravel): dùng họ tên.
            'name' => $source->full_name,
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

        if (! $this->users->delete($id)) {
            throw new RuntimeException("Could not delete user #{$id} before changing its account type");
        }
    }

    public function approvedEvent(Authenticatable $account): RegistrationApproved
    {
        /** @var User $account */
        return new UserRegistrationApproved($account);
    }
}
