<?php

declare(strict_types=1);

namespace App\Module\Identity\Test\Feature;

use App\Module\Identity\Domain\Enum\AccountStatus;
use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use App\Module\Identity\Infrastructure\Notification\ResetPasswordNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ForgotPasswordTest extends TestCase
{
    use RefreshDatabase;

    private const GENERIC_MESSAGE = 'If the email is registered, a password reset link has been sent';

    private function createMentor(string $email): Mentor
    {
        return Mentor::query()->create([
            'full_name' => 'Trần Minh Anh',
            'email' => $email,
            'birth_date' => '1995-10-20',
            'status' => AccountStatus::Active,
            'password' => 'old-password-1',
        ]);
    }

    public function test_youth_receives_a_queued_reset_link_and_a_token_is_stored(): void
    {
        Notification::fake();
        config(['identity.password_reset.frontend_url' => 'https://game.example.com/reset-password']);
        $user = User::factory()->create(['email' => 'youth@example.com']);

        $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'youth@example.com',
            'account_type' => AccountType::Youth->value,
        ])
            ->assertOk()
            ->assertJsonPath('message', self::GENERIC_MESSAGE);

        Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) {
            $this->assertInstanceOf(ShouldQueue::class, $notification);
            $this->assertStringStartsWith('https://game.example.com/reset-password?token=', $notification->url);
            $this->assertStringContainsString('email=youth%40example.com', $notification->url);
            $this->assertStringContainsString('account_type=youth', $notification->url);
            $this->assertSame(60, $notification->expireMinutes);

            return true;
        });
        $this->assertDatabaseHas('user_password_reset_tokens', ['email' => 'youth@example.com']);
        $this->assertDatabaseMissing('mentor_password_reset_tokens', ['email' => 'youth@example.com']);
    }

    public function test_mentor_receives_a_reset_link(): void
    {
        Notification::fake();
        $mentor = $this->createMentor('mentor@example.com');

        $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'mentor@example.com',
            'account_type' => AccountType::Mentor->value,
        ])
            ->assertOk()
            ->assertJsonPath('message', self::GENERIC_MESSAGE);

        Notification::assertSentTo($mentor, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) {
            $this->assertStringContainsString('account_type=mentor', $notification->url);

            return true;
        });
        $this->assertDatabaseHas('mentor_password_reset_tokens', ['email' => 'mentor@example.com']);
        $this->assertDatabaseMissing('user_password_reset_tokens', ['email' => 'mentor@example.com']);
    }

    public function test_same_email_on_youth_and_mentor_uses_separate_token_tables(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'shared@example.com']);
        $mentor = $this->createMentor('shared@example.com');

        $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'shared@example.com',
            'account_type' => AccountType::Youth->value,
        ])->assertOk();

        Notification::assertSentTo($user, ResetPasswordNotification::class);
        Notification::assertNotSentTo($mentor, ResetPasswordNotification::class);
        $this->assertDatabaseHas('user_password_reset_tokens', ['email' => 'shared@example.com']);
        $this->assertDatabaseMissing('mentor_password_reset_tokens', ['email' => 'shared@example.com']);

        $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'shared@example.com',
            'account_type' => AccountType::Mentor->value,
        ])->assertOk();

        Notification::assertSentTo($mentor, ResetPasswordNotification::class);
        $this->assertDatabaseHas('user_password_reset_tokens', ['email' => 'shared@example.com']);
        $this->assertDatabaseHas('mentor_password_reset_tokens', ['email' => 'shared@example.com']);
    }

    public function test_unknown_email_gets_the_same_response_and_no_mail(): void
    {
        Notification::fake();
        User::factory()->create(['email' => 'youth@example.com']);

        $known = $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'youth@example.com',
            'account_type' => AccountType::Youth->value,
        ]);
        $unknown = $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'nobody@example.com',
            'account_type' => AccountType::Youth->value,
        ]);

        $unknown->assertOk()->assertJsonPath('message', self::GENERIC_MESSAGE);
        $this->assertSame($known->getContent(), $unknown->getContent());
        Notification::assertSentTimes(ResetPasswordNotification::class, 1);
        $this->assertDatabaseMissing('user_password_reset_tokens', ['email' => 'nobody@example.com']);
    }

    public function test_second_request_within_throttle_window_is_silent_and_sends_nothing_more(): void
    {
        Notification::fake();
        User::factory()->create(['email' => 'youth@example.com']);

        $first = $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'youth@example.com',
            'account_type' => AccountType::Youth->value,
        ]);
        $second = $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'youth@example.com',
            'account_type' => AccountType::Youth->value,
        ]);

        // Bị broker throttle (60 giây) vẫn trả đúng thông báo chung, không lộ email đã đăng ký.
        $second->assertOk();
        $this->assertSame($first->getContent(), $second->getContent());
        Notification::assertSentTimes(ResetPasswordNotification::class, 1);
    }

    public function test_link_falls_back_to_app_url_when_frontend_url_is_not_configured(): void
    {
        Notification::fake();
        config(['identity.password_reset.frontend_url' => null]);
        $user = User::factory()->create(['email' => 'youth@example.com']);

        $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'youth@example.com',
            'account_type' => AccountType::Youth->value,
        ])->assertOk();

        Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) {
            $this->assertStringStartsWith(url('/reset-password').'?token=', $notification->url);

            return true;
        });
    }

    public function test_email_and_account_type_are_required_and_must_be_valid(): void
    {
        Notification::fake();

        $this->postJson('/api/v1/auth/forgot-password', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'account_type']);

        $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'not-an-email',
            'account_type' => 'invalid',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'account_type']);

        Notification::assertNothingSent();
    }

    public function test_endpoint_is_rate_limited_per_client(): void
    {
        Notification::fake();

        foreach (range(1, 5) as $i) {
            $this->postJson('/api/v1/auth/forgot-password', [
                'email' => "user{$i}@example.com",
                'account_type' => AccountType::Youth->value,
            ])->assertOk();
        }

        $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'user6@example.com',
            'account_type' => AccountType::Youth->value,
        ])->assertStatus(429);
    }

    public function test_mail_renders_with_the_link_app_name_and_expiry(): void
    {
        config(['app.name' => 'Tay Trong Bàn Tay']);
        $user = User::factory()->make(['full_name' => 'Nguyễn Thiện Nhân']);
        $link = 'https://game.example.com/reset-password?token=abc';

        $mail = (new ResetPasswordNotification($link, 60))->toMail($user);
        $html = (string) $mail->render();

        $this->assertSame('Đặt lại mật khẩu - Tay Trong Bàn Tay', $mail->subject);
        $this->assertStringContainsString($link, $html);
        $this->assertStringContainsString('Nguyễn Thiện Nhân', $html);
        $this->assertStringContainsString('60 phút', $html);
    }
}
