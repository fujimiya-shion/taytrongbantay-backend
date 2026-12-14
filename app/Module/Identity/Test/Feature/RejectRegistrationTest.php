<?php

declare(strict_types=1);

namespace App\Module\Identity\Test\Feature;

use App\Module\Admin\Domain\Model\Admin;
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
use Illuminate\Contracts\Queue\ShouldQueue;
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

    public function test_reviewing_admin_is_stored(): void
    {
        $admin = Admin::query()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => PasswordHasher::hash('secret1234'),
        ]);
        $user = $this->pendingUser();

        $this->reject(AccountType::Youth, $user->id, 'Thiếu thông tin.', reviewedBy: $admin->id);

        $this->assertDatabaseHas('users', ['id' => $user->id, 'reviewed_by' => $admin->id]);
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
            $this->assertSame([
                'reason' => [__('identity::registration_review.errors.reason_field_required')],
            ], $e->errors());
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
            $this->assertSame([
                'status' => [__('identity::registration_review.errors.not_pending_status', [
                    'status' => __('identity::registration_review.account_statuses.'.$status->value),
                ])],
            ], $e->errors());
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

    public function test_rejection_email_is_queued_and_uses_translations(): void
    {
        $notification = new RegistrationRejectedNotification('Không tìm thấy Hội thánh đã khai.');
        $app = config('app.name');

        app()->setLocale('vi');
        $vi = $notification->toMail($this->pendingUser());

        $this->assertInstanceOf(ShouldQueue::class, $notification);
        $this->assertSame("Đăng ký chưa được duyệt - {$app}", $vi->subject);
        $this->assertSame('Xin chào Nguyễn Văn An,', $vi->greeting);
        $this->assertContains('Lý do: Không tìm thấy Hội thánh đã khai.', $vi->introLines);

        app()->setLocale('en');
        $en = $notification->toMail($this->pendingUser(['email' => 'other@example.com']));
        $this->assertSame("Your registration was not approved - {$app}", $en->subject);
        $this->assertContains('Reason: Không tìm thấy Hội thánh đã khai.', $en->introLines);
    }

    public function test_error_messages_come_from_the_language_files(): void
    {
        // Chuỗi viết thẳng: phát hiện thiếu key hoặc sai chữ trong file ngôn ngữ.
        app()->setLocale('en');
        $notPending = new RegistrationNotPendingException(AccountStatus::Locked);
        $this->assertSame('Only pending registrations can be approved or rejected', $notPending->getMessage());
        $this->assertSame(['status' => ['The account is already locked.']], $notPending->errors());
        $this->assertSame(['reason' => ['The reason field is required.']], (new RejectionReasonRequiredException)->errors());

        app()->setLocale('vi');
        $notPending = new RegistrationNotPendingException(AccountStatus::Active);
        $this->assertSame('Chỉ duyệt hoặc từ chối được tài khoản đang chờ duyệt', $notPending->getMessage());
        $this->assertSame(['status' => ['Tài khoản đang ở trạng thái hoạt động.']], $notPending->errors());
        $this->assertSame(['reason' => ['Vui lòng nhập lý do.']], (new RejectionReasonRequiredException)->errors());
    }

    private function reject(
        AccountType $accountType,
        int $accountId,
        string $reason,
        ?int $reviewedBy = null,
    ): RejectRegistrationOutput {
        return app(RejectRegistrationUseCase::class)->execute(
            new RejectRegistrationCommand($accountType, $accountId, $reason, $reviewedBy),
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
