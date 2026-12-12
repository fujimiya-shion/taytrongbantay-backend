<?php

declare(strict_types=1);

namespace App\Module\Identity\Test\Feature;

use App\Module\Identity\Application\Command\RejectRegistrationCommand;
use App\Module\Identity\Application\Output\RejectRegistrationOutput;
use App\Module\Identity\Application\UseCase\RejectRegistrationUseCase;
use App\Module\Identity\Domain\Enum\AccountStatus;
use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Exception\RegistrationNotPendingException;
use App\Module\Identity\Domain\Exception\RejectionReasonRequiredException;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use App\Module\Identity\Infrastructure\Notification\RegistrationRejectedNotification;
use App\Shared\Security\PasswordHasher;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RejectRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    public function test_rejecting_a_pending_youth_stores_the_reason_and_notifies(): void
    {
        $user = $this->pendingUser();

        $account = $this->reject(AccountType::Youth, $user->id, '  Không tìm thấy Hội thánh đã khai.  ')->account;

        $this->assertInstanceOf(User::class, $account);
        $this->assertSame(AccountStatus::Rejected, $account->status);
        $this->assertSame('Không tìm thấy Hội thánh đã khai.', $account->rejection_reason);
        $this->assertNotNull($account->reviewed_at);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'status' => AccountStatus::Rejected->value,
            'rejection_reason' => 'Không tìm thấy Hội thánh đã khai.',
        ]);

        Notification::assertSentTo(
            $account,
            RegistrationRejectedNotification::class,
            fn (RegistrationRejectedNotification $n) => $n->reason === 'Không tìm thấy Hội thánh đã khai.',
        );
    }

    public function test_rejecting_a_pending_mentor(): void
    {
        $mentor = Mentor::query()->create([
            'full_name' => 'Trần Thị Bình',
            'email' => 'mentor@example.com',
            'church_id' => 3,
            'birth_date' => '1995-03-20',
            'status' => AccountStatus::Pending,
            'password' => PasswordHasher::hash('secret1234'),
        ]);

        $account = $this->reject(AccountType::Mentor, $mentor->id, 'Chưa xác nhận được vai trò ACHD.')->account;

        $this->assertInstanceOf(Mentor::class, $account);
        $this->assertDatabaseHas('mentors', [
            'id' => $mentor->id,
            'status' => AccountStatus::Rejected->value,
            'rejection_reason' => 'Chưa xác nhận được vai trò ACHD.',
        ]);
        Notification::assertSentTo($account, RegistrationRejectedNotification::class);
    }

    #[DataProvider('blankReasons')]
    public function test_reason_is_required(string $reason): void
    {
        $user = $this->pendingUser();

        try {
            $this->reject(AccountType::Youth, $user->id, $reason);
            $this->fail('Expected RejectionReasonRequiredException.');
        } catch (RejectionReasonRequiredException $e) {
            $this->assertSame(422, $e->status());
            $this->assertSame(['reason' => ['The reason field is required.']], $e->errors());
        }

        $this->assertDatabaseHas('users', ['id' => $user->id, 'status' => AccountStatus::Pending->value, 'rejection_reason' => null]);
        Notification::assertNothingSent();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function blankReasons(): array
    {
        return [
            'empty' => [''],
            'whitespace' => ["   \n\t "],
        ];
    }

    #[DataProvider('reviewedStatuses')]
    public function test_only_pending_registrations_can_be_rejected(AccountStatus $status): void
    {
        $user = $this->pendingUser(['status' => $status]);

        try {
            $this->reject(AccountType::Youth, $user->id, 'Lý do bất kỳ');
            $this->fail('Expected RegistrationNotPendingException.');
        } catch (RegistrationNotPendingException $e) {
            $this->assertSame(['status' => ["The account is already {$status->value}."]], $e->errors());
        }

        $this->assertDatabaseHas('users', ['id' => $user->id, 'status' => $status->value, 'rejection_reason' => null]);
        Notification::assertNothingSent();
    }

    /**
     * @return array<string, array{AccountStatus}>
     */
    public static function reviewedStatuses(): array
    {
        return [
            'active' => [AccountStatus::Active],
            'rejected' => [AccountStatus::Rejected],
            'locked' => [AccountStatus::Locked],
        ];
    }

    public function test_unknown_account_throws_model_not_found(): void
    {
        $this->expectException(ModelNotFoundException::class);

        $this->reject(AccountType::Mentor, 999, 'Lý do bất kỳ');
    }

    public function test_rejection_email_contains_the_reason(): void
    {
        app()->setLocale('vi');
        $mail = (new RegistrationRejectedNotification('Không tìm thấy Hội thánh đã khai.'))
            ->toMail($this->pendingUser());

        $this->assertSame('Đăng ký chưa được duyệt - '.config('app.name'), $mail->subject);
        $this->assertSame('Xin chào Nguyễn Văn An,', $mail->greeting);
        $this->assertContains('Lý do: Không tìm thấy Hội thánh đã khai.', $mail->introLines);
    }

    private function reject(AccountType $accountType, int $accountId, string $reason): RejectRegistrationOutput
    {
        return app(RejectRegistrationUseCase::class)->execute(
            new RejectRegistrationCommand($accountType, $accountId, $reason),
        );
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function pendingUser(array $overrides = []): User
    {
        return User::factory()->create([
            'name' => 'Nguyễn Văn An',
            'full_name' => 'Nguyễn Văn An',
            'email' => 'youth@example.com',
            'church_id' => 12,
            'birth_date' => '2010-05-15',
            'status' => AccountStatus::Pending,
            'email_verified_at' => null,
            'password' => PasswordHasher::hash('secret1234'),
            ...$overrides,
        ]);
    }
}
