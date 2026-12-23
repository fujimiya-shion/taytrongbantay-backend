<?php

declare(strict_types=1);

namespace App\Module\Identity\Test\Feature;

use App\Module\Admin\Domain\Model\Admin;
use App\Module\Identity\Application\Command\ApproveRegistrationCommand;
use App\Module\Identity\Application\UseCase\ApproveRegistrationUseCase;
use App\Module\Identity\Domain\Enum\AccountStatus;
use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Enum\ParentalConsentMethod;
use App\Module\Identity\Domain\Exception\ParentalConsentRequiredException;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use App\Shared\Security\PasswordHasher;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Đồng ý của phụ huynh khi duyệt Thiếu niên chưa đủ tuổi (US-02.10 #41, task #110, DEC-05 #16).
 */
class ApproveRegistrationParentalConsentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->travelTo(Carbon::parse('2026-12-24 09:00:00'));
    }

    // AC1: thiếu đồng ý thì chặn duyệt, kèm lý do theo field.
    public function test_ac1_minor_without_consent_is_not_approved(): void
    {
        $user = $this->pendingUser('2010-05-15');

        try {
            $this->approve(AccountType::Youth, $user->id, consent: false);
            $this->fail('Approval should be blocked without parental consent');
        } catch (ParentalConsentRequiredException $exception) {
            $this->assertSame(422, $exception->status());
            $this->assertStringContainsString('18', $exception->getMessage());
            $this->assertArrayHasKey('parental_consent', $exception->errors());
        }

        $user->refresh();
        $this->assertSame(AccountStatus::Pending, $user->status);
        $this->assertNull($user->reviewed_at);
        $this->assertNull($user->parental_consent_at);
        Notification::assertNothingSent();
    }

    // Quy tắc 2: lưu thời điểm, cách xác nhận, ai xác nhận.
    public function test_consent_evidence_is_stored_with_the_approval(): void
    {
        $admin = Admin::query()->create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'secret1234']);
        $user = $this->pendingUser('2010-05-15');

        $this->approve(AccountType::Youth, $user->id, consent: true, reviewedBy: $admin->id);

        $user->refresh();
        $this->assertSame(AccountStatus::Active, $user->status);
        $this->assertSame('2026-12-24 09:00:00', $user->parental_consent_at->toDateTimeString());
        $this->assertSame(ParentalConsentMethod::ChurchRecord, $user->parental_consent_method);
        $this->assertSame('admin', $user->parental_consent_by_type);
        $this->assertSame($admin->id, $user->parental_consent_by_id);
    }

    public function test_consent_is_required_until_the_eighteenth_birthday(): void
    {
        $adult = $this->pendingUser('2008-12-24', 'adult@example.com');
        $minor = $this->pendingUser('2008-12-25', 'minor@example.com');

        $this->approve(AccountType::Youth, $adult->id, consent: false);
        $this->assertSame(AccountStatus::Active, $adult->refresh()->status);

        $this->expectException(ParentalConsentRequiredException::class);
        $this->approve(AccountType::Youth, $minor->id, consent: false);
    }

    public function test_no_parental_evidence_is_stored_for_an_adult(): void
    {
        $user = $this->pendingUser('2000-01-01');

        $this->approve(AccountType::Youth, $user->id, consent: true);

        $this->assertNull($user->refresh()->parental_consent_at);
    }

    public function test_adult_age_comes_from_config(): void
    {
        config(['identity.parental_consent.adult_age' => 16]);
        $user = $this->pendingUser('2010-05-15');

        $this->approve(AccountType::Youth, $user->id, consent: false);

        $this->assertSame(AccountStatus::Active, $user->refresh()->status);
    }

    public function test_missing_birth_date_is_treated_as_a_minor(): void
    {
        $user = $this->pendingUser(null);

        $this->expectException(ParentalConsentRequiredException::class);
        $this->approve(AccountType::Youth, $user->id, consent: false);
    }

    // Đổi ACHD → Thiếu niên: kiểm tra theo loại đích, bằng chứng nằm trên bản ghi users mới.
    public function test_changing_a_minor_from_mentor_to_youth_needs_consent(): void
    {
        $mentor = $this->pendingMentor('2010-05-15');

        try {
            $this->approve(AccountType::Mentor, $mentor->id, consent: false, approveAs: AccountType::Youth);
            $this->fail('Approval should be blocked without parental consent');
        } catch (ParentalConsentRequiredException) {
            $this->assertSame(AccountStatus::Pending, $mentor->refresh()->status);
            $this->assertDatabaseCount('users', 0);
        }

        $account = $this->approve(AccountType::Mentor, $mentor->id, consent: true, approveAs: AccountType::Youth);

        $this->assertInstanceOf(User::class, $account);
        $this->assertNotNull($account->refresh()->parental_consent_at);
    }

    private function approve(
        AccountType $type,
        int $id,
        bool $consent,
        ?AccountType $approveAs = null,
        ?int $reviewedBy = null,
    ): Authenticatable {
        return app(ApproveRegistrationUseCase::class)->execute(new ApproveRegistrationCommand(
            accountType: $type,
            accountId: $id,
            approveAs: $approveAs,
            reviewedBy: $reviewedBy,
            parentalConsentConfirmed: $consent,
        ))->account;
    }

    private function pendingUser(?string $birthDate, string $email = 'youth@example.com'): User
    {
        return User::factory()->create([
            'full_name' => 'Nguyễn Văn An',
            'email' => $email,
            'birth_date' => $birthDate,
            'status' => AccountStatus::Pending,
        ]);
    }

    private function pendingMentor(string $birthDate): Mentor
    {
        return Mentor::query()->create([
            'full_name' => 'Trần Thị Bình',
            'email' => 'mentor@example.com',
            'birth_date' => $birthDate,
            'status' => AccountStatus::Pending,
            'password' => PasswordHasher::hash('secret1234'),
        ]);
    }
}
