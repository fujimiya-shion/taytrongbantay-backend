<?php

declare(strict_types=1);

namespace App\Module\Identity\Test\Feature;

use App\Module\Identity\Domain\Enum\AccountStatus;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use App\Module\Identity\Infrastructure\Notification\VerifyEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Gửi lại email xác thực (US-02.02 #34, task #98).
 */
class ResendVerificationEmailTest extends TestCase
{
    use RefreshDatabase;

    private const MESSAGE = 'If the email is registered and not yet verified, a new verification link has been sent';

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    public function test_email_and_account_type_are_required(): void
    {
        $this->postJson('/api/v1/auth/email/resend', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'account_type']);

        $this->resend('youth@example.com', 'admin')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['account_type']);
    }

    public function test_same_email_in_both_tables_only_resends_to_requested_account_type(): void
    {
        // users và mentors là 2 bảng riêng: cùng email vẫn có thể tồn tại ở cả hai.
        $user = User::query()->create($this->attributes('same@example.com'));
        $mentor = Mentor::query()->create($this->attributes('same@example.com'));

        $this->resend('same@example.com', 'mentor')->assertOk();

        Notification::assertSentTo($mentor, VerifyEmailNotification::class);
        Notification::assertNotSentTo($user, VerifyEmailNotification::class);
    }

    public function test_wrong_account_type_sends_nothing_with_same_response(): void
    {
        Mentor::query()->create($this->attributes('mentor@example.com'));

        $this->resend('mentor@example.com', 'youth')->assertOk()->assertJsonPath('message', self::MESSAGE);

        Notification::assertNothingSent();
    }

    public function test_attempt_limit_comes_from_config(): void
    {
        config(['identity.email_verification.resend.max_attempts' => 1]);
        User::query()->create($this->attributes('youth@example.com'));

        $this->resend('youth@example.com')->assertOk();
        $this->resend('youth@example.com')->assertTooManyRequests();
    }

    public function test_unverified_youth_receives_new_link(): void
    {
        $user = User::query()->create($this->attributes('youth@example.com'));

        $this->resend('youth@example.com')->assertOk()->assertJsonPath('message', self::MESSAGE);

        Notification::assertSentTo($user, VerifyEmailNotification::class);
    }

    public function test_unverified_mentor_receives_new_link(): void
    {
        $mentor = Mentor::query()->create($this->attributes('mentor@example.com'));

        $this->resend('mentor@example.com', 'mentor')->assertOk();

        Notification::assertSentTo($mentor, VerifyEmailNotification::class);
    }

    public function test_unknown_or_verified_email_gets_same_response_without_mail(): void
    {
        User::query()->create($this->attributes('verified@example.com') + ['email_verified_at' => now()]);

        $this->resend('nobody@example.com')->assertOk()->assertJsonPath('message', self::MESSAGE);
        $this->resend('verified@example.com')->assertOk()->assertJsonPath('message', self::MESSAGE);

        Notification::assertNothingSent();
    }

    public function test_fourth_request_within_15_minutes_is_blocked(): void
    {
        User::query()->create($this->attributes('youth@example.com'));

        for ($i = 0; $i < 3; $i++) {
            $this->resend('youth@example.com')->assertOk();
        }

        $this->resend('youth@example.com')
            ->assertTooManyRequests()
            ->assertJsonPath('message', 'Too many verification email requests, please try again later');
        Notification::assertCount(3);

        $this->travel(16)->minutes();
        $this->resend('youth@example.com')->assertOk();
    }

    public function test_counter_is_separate_per_email_and_per_ip(): void
    {
        $youth = User::query()->create($this->attributes('youth@example.com'));
        $other = User::query()->create($this->attributes('other@example.com'));

        for ($i = 0; $i < 3; $i++) {
            $this->resend('youth@example.com')->assertOk();
        }
        $this->resend('youth@example.com')->assertTooManyRequests();

        // Cùng IP nhưng email khác: bộ đếm riêng.
        $this->resend('other@example.com')->assertOk();
        Notification::assertSentToTimes($other, VerifyEmailNotification::class, 1);

        // Cùng email nhưng IP khác: bộ đếm riêng.
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2']);
        $this->resend('youth@example.com')->assertOk();
        Notification::assertSentToTimes($youth, VerifyEmailNotification::class, 4);
    }

    public function test_counter_ignores_email_letter_case(): void
    {
        User::query()->create($this->attributes('youth@example.com'));

        // Đổi hoa/thường không lách được giới hạn.
        $this->resend('youth@example.com')->assertOk();
        $this->resend('YOUTH@example.com')->assertOk();
        $this->resend('Youth@Example.com')->assertOk();

        $this->resend('youth@example.com')->assertTooManyRequests();
    }

    private function resend(string $email, string $accountType = 'youth'): TestResponse
    {
        return $this->postJson('/api/v1/auth/email/resend', ['email' => $email, 'account_type' => $accountType]);
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(string $email): array
    {
        return [
            'full_name' => 'Nguyễn Văn A',
            'email' => $email,
            'password' => 'secret1234',
            'church_id' => 1,
            'birth_date' => '2008-05-15',
            'status' => AccountStatus::Pending,
        ];
    }
}
