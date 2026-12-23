<?php

declare(strict_types=1);

namespace App\Module\Identity\Test\Feature;

use App\Module\Admin\Domain\Model\Admin;
use App\Module\Identity\Application\Command\ApproveRegistrationCommand;
use App\Module\Identity\Application\Output\ApproveRegistrationOutput;
use App\Module\Identity\Application\UseCase\ApproveRegistrationUseCase;
use App\Module\Identity\Domain\Enum\AccountStatus;
use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Event\MentorRegistrationApproved;
use App\Module\Identity\Domain\Event\UserRegistrationApproved;
use App\Module\Identity\Domain\Exception\AccountEmailConflictException;
use App\Module\Identity\Domain\Exception\RegistrationNotPendingException;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use App\Module\Identity\Infrastructure\Notification\RegistrationApprovedNotification;
use App\Shared\Security\PasswordHasher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ApproveRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        Event::fake([UserRegistrationApproved::class, MentorRegistrationApproved::class]);
    }

    public function test_approving_a_pending_youth_activates_the_account_and_notifies(): void
    {
        $user = $this->pendingUser();

        $account = $this->approve(AccountType::Youth, $user->id)->account;

        $this->assertInstanceOf(User::class, $account);
        $this->assertSame($user->id, $account->id);
        $this->assertSame(AccountStatus::Active, $account->status);
        $this->assertNotNull($account->reviewed_at);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'status' => AccountStatus::Active->value,
            'rejection_reason' => null,
        ]);

        Notification::assertSentTo(
            $account,
            RegistrationApprovedNotification::class,
            fn (RegistrationApprovedNotification $n) => $n->accountType === AccountType::Youth,
        );
        Event::assertDispatched(UserRegistrationApproved::class, fn (UserRegistrationApproved $e) => $e->user->is($account));
        Event::assertNotDispatched(MentorRegistrationApproved::class);
    }

    public function test_approving_a_pending_mentor_keeps_the_mentor_type(): void
    {
        $mentor = $this->pendingMentor();

        // Chọn đúng loại đã đăng ký cũng là "giữ loại": không chuyển bảng.
        $account = $this->approve(AccountType::Mentor, $mentor->id, approveAs: AccountType::Mentor)->account;

        $this->assertInstanceOf(Mentor::class, $account);
        $this->assertSame($mentor->id, $account->id);
        $this->assertSame(AccountStatus::Active, $account->status);
        $this->assertDatabaseCount('mentors', 1);
        $this->assertDatabaseCount('users', 0);

        Notification::assertSentTo(
            $account,
            RegistrationApprovedNotification::class,
            fn (RegistrationApprovedNotification $n) => $n->accountType === AccountType::Mentor,
        );
        Event::assertDispatched(MentorRegistrationApproved::class, fn (MentorRegistrationApproved $e) => $e->mentor->is($account));
    }

    public function test_reviewing_admin_is_stored(): void
    {
        $admin = Admin::query()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => PasswordHasher::hash('secret1234'),
        ]);
        $mentor = $this->pendingMentor();

        $account = $this->approve(AccountType::Mentor, $mentor->id, approveAs: AccountType::Youth, reviewedBy: $admin->id)->account;

        $this->assertDatabaseHas('users', ['id' => $account->id, 'reviewed_by' => $admin->id]);
    }

    public function test_changing_mentor_to_youth_moves_the_account_to_users(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 08:00:00'));
        $mentor = $this->pendingMentor(['email_verified_at' => Carbon::parse('2026-12-01 08:05:00')]);
        $this->travelBack();

        $account = $this->approve(AccountType::Mentor, $mentor->id, approveAs: AccountType::Youth)->account;

        $this->assertDatabaseMissing('mentors', ['id' => $mentor->id]);
        $this->assertInstanceOf(User::class, $account);
        $this->assertDatabaseHas('users', [
            'id' => $account->id,
            'email' => 'mentor@example.com',
            'name' => 'Trần Thị Bình',
            'full_name' => 'Trần Thị Bình',
            'church_id' => null,
            'church_other' => 'Hội thánh Tin Lành Bình Thạnh',
            'status' => AccountStatus::Active->value,
        ]);
        $this->assertSame('1995-03-20', $account->birth_date->toDateString());
        $this->assertSame('2026-12-01 08:05:00', $account->email_verified_at->toDateTimeString());
        $this->assertSame('2026-12-01 08:00:00', $account->fresh()->created_at->toDateTimeString());
        $this->assertNotNull($account->reviewed_at);
        $this->assertTrue(PasswordHasher::matches('secret1234', $account->fresh()->password));

        Notification::assertSentTo(
            $account,
            RegistrationApprovedNotification::class,
            fn (RegistrationApprovedNotification $n) => $n->accountType === AccountType::Youth,
        );
        Notification::assertNotSentTo($mentor, RegistrationApprovedNotification::class);
        Event::assertDispatched(UserRegistrationApproved::class, fn (UserRegistrationApproved $e) => $e->user->is($account));
        Event::assertNotDispatched(MentorRegistrationApproved::class);
    }

    public function test_changing_youth_to_mentor_moves_the_account_to_mentors(): void
    {
        $user = $this->pendingUser();

        $account = $this->approve(AccountType::Youth, $user->id, approveAs: AccountType::Mentor)->account;

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertInstanceOf(Mentor::class, $account);
        $this->assertDatabaseHas('mentors', [
            'id' => $account->id,
            'email' => 'youth@example.com',
            'full_name' => 'Nguyễn Văn An',
            'church_id' => 12,
            'status' => AccountStatus::Active->value,
        ]);
        $this->assertSame('2010-05-15', $account->birth_date->toDateString());
        $this->assertNull($account->email_verified_at);
        $this->assertTrue(PasswordHasher::matches('secret1234', $account->fresh()->password));

        Notification::assertSentTo(
            $account,
            RegistrationApprovedNotification::class,
            fn (RegistrationApprovedNotification $n) => $n->accountType === AccountType::Mentor,
        );
        Event::assertDispatched(MentorRegistrationApproved::class, fn (MentorRegistrationApproved $e) => $e->mentor->is($account));
        Event::assertNotDispatched(UserRegistrationApproved::class);
    }

    public function test_type_change_is_refused_when_the_target_table_already_has_the_email(): void
    {
        $mentor = $this->pendingMentor();
        // Email chỉ unique trong từng loại (#194): người này đã có tài khoản Thiếu niên cùng email.
        User::factory()->create(['email' => 'mentor@example.com', 'status' => AccountStatus::Active]);

        try {
            $this->approve(AccountType::Mentor, $mentor->id, approveAs: AccountType::Youth);
            $this->fail('Expected AccountEmailConflictException.');
        } catch (AccountEmailConflictException $e) {
            $this->assertSame(409, $e->status());
            $this->assertSame([
                'email' => [__('identity::registration_review.errors.email_conflict_field', [
                    'type' => __('identity::registration_review.account_types.youth'),
                ])],
            ], $e->errors());
        }

        // Không xoá gì: mentor còn nguyên, vẫn chờ duyệt.
        $this->assertDatabaseHas('mentors', ['id' => $mentor->id, 'status' => AccountStatus::Pending->value]);
        $this->assertDatabaseCount('users', 1);
        Notification::assertNothingSent();
        Event::assertNotDispatched(UserRegistrationApproved::class);
    }

    public function test_email_conflict_message_comes_from_the_language_files(): void
    {
        // Chuỗi viết thẳng: phát hiện thiếu key hoặc sai chữ trong file ngôn ngữ.
        app()->setLocale('en');
        $conflict = new AccountEmailConflictException(AccountType::Youth);
        $this->assertSame('A Youth account with this email already exists', $conflict->getMessage());
        $this->assertSame(['email' => ['This email is already used by a Youth account.']], $conflict->errors());

        app()->setLocale('vi');
        $conflict = new AccountEmailConflictException(AccountType::Mentor);
        $this->assertSame('Đã có tài khoản Anh Chị Hướng Dẫn (ACHD) dùng email này', $conflict->getMessage());
        $this->assertSame(
            ['email' => ['Email này đã được dùng cho một tài khoản Anh Chị Hướng Dẫn (ACHD).']],
            $conflict->errors(),
        );
    }

    public function test_approving_an_already_transferred_registration_again_finds_nothing(): void
    {
        // Admin thứ hai bấm duyệt sau khi Admin thứ nhất đã đổi loại (bản ghi cũ đã bị xoá dưới khoá dòng).
        $mentor = $this->pendingMentor();
        $this->approve(AccountType::Mentor, $mentor->id, approveAs: AccountType::Youth);

        try {
            $this->approve(AccountType::Mentor, $mentor->id, approveAs: AccountType::Youth);
            $this->fail('Expected ModelNotFoundException.');
        } catch (ModelNotFoundException) {
        }

        $this->assertDatabaseCount('users', 1);
        Notification::assertCount(1);
        Event::assertDispatchedTimes(UserRegistrationApproved::class, 1);
    }

    #[DataProvider('reviewedStatuses')]
    public function test_only_pending_registrations_can_be_approved(AccountStatus $status): void
    {
        $user = $this->pendingUser(['status' => $status]);

        try {
            $this->approve(AccountType::Youth, $user->id, approveAs: AccountType::Mentor);
            $this->fail('Expected RegistrationNotPendingException.');
        } catch (RegistrationNotPendingException $e) {
            $this->assertSame(422, $e->status());
            $this->assertSame([
                'status' => [__('identity::registration_review.errors.not_pending_status', [
                    'status' => __('identity::registration_review.account_statuses.'.$status->value),
                ])],
            ], $e->errors());
        }

        $this->assertDatabaseHas('users', ['id' => $user->id, 'status' => $status->value]);
        $this->assertDatabaseCount('mentors', 0);
        Notification::assertNothingSent();
        Event::assertNotDispatched(MentorRegistrationApproved::class);
        Event::assertNotDispatched(UserRegistrationApproved::class);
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
        $this->pendingUser();

        $this->expectException(ModelNotFoundException::class);

        // Id có thật ở bảng users nhưng hỏi ở bảng mentors.
        $this->approve(AccountType::Mentor, User::query()->value('id'));
    }

    public function test_approval_email_is_queued_and_uses_translations(): void
    {
        $notification = new RegistrationApprovedNotification(AccountType::Mentor);
        $app = config('app.name');

        app()->setLocale('vi');
        $mail = $notification->toMail($this->pendingMentor());

        $this->assertInstanceOf(ShouldQueue::class, $notification);
        $this->assertSame("Tài khoản đã được duyệt - {$app}", $mail->subject);
        $this->assertSame('Xin chào Trần Thị Bình,', $mail->greeting);
        $this->assertContains('Loại tài khoản: Anh Chị Hướng Dẫn (ACHD).', $mail->introLines);

        app()->setLocale('en');
        $mail = $notification->toMail($this->pendingMentor(['email' => 'other@example.com']));
        $this->assertSame("Your account has been approved - {$app}", $mail->subject);
        $this->assertContains('Account type: Mentor (ACHD).', $mail->introLines);
    }

    private function approve(
        AccountType $accountType,
        int $accountId,
        ?AccountType $approveAs = null,
        ?int $reviewedBy = null,
        bool $parentalConsentConfirmed = true,
    ): ApproveRegistrationOutput {
        return app(ApproveRegistrationUseCase::class)->execute(
            new ApproveRegistrationCommand($accountType, $accountId, $approveAs, $reviewedBy, $parentalConsentConfirmed),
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

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function pendingMentor(array $overrides = []): Mentor
    {
        return Mentor::query()->create([
            'full_name' => 'Trần Thị Bình',
            'email' => 'mentor@example.com',
            'church_other' => 'Hội thánh Tin Lành Bình Thạnh',
            'birth_date' => '1995-03-20',
            'status' => AccountStatus::Pending,
            'password' => PasswordHasher::hash('secret1234'),
            ...$overrides,
        ]);
    }
}
