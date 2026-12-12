<?php

declare(strict_types=1);

namespace App\Module\Identity\Test\Feature;

use App\Module\Identity\Domain\Enum\AccountStatus;
use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use App\Module\Identity\Infrastructure\Notification\MailEmailVerificationNotifier;
use App\Module\Identity\Infrastructure\Notification\VerifyEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Xác thực email (US-02.02 #34, task #98).
 */
class VerifyEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_sends_verification_email_with_working_link(): void
    {
        Notification::fake();

        $this->postJson('/api/v1/auth/register', [
            'full_name' => 'Nguyễn Thiện Nhân',
            'email' => 'youth@example.com',
            'account_type' => AccountType::Youth->value,
            'church_id' => 1,
            'birth_date' => '15/05/2008',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ])->assertCreated();

        $user = User::query()->where('email', 'youth@example.com')->firstOrFail();
        $url = null;
        Notification::assertSentTo($user, VerifyEmailNotification::class, function (VerifyEmailNotification $notification) use (&$url) {
            $url = $notification->url;

            return $notification->expireHours === 24;
        });

        $this->getJson($url)->assertOk()->assertJsonPath('data.already_verified', false);
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_mentor_registration_also_sends_verification_email(): void
    {
        Notification::fake();

        $this->postJson('/api/v1/auth/register', [
            'full_name' => 'Trần Minh Anh',
            'email' => 'mentor@example.com',
            'account_type' => AccountType::Mentor->value,
            'church_id' => 2,
            'birth_date' => '20/10/1995',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ])->assertCreated();

        Notification::assertSentTo(
            Mentor::query()->where('email', 'mentor@example.com')->firstOrFail(),
            VerifyEmailNotification::class,
        );
    }

    public function test_valid_link_verifies_youth_email(): void
    {
        $user = $this->createUser();

        $this->getJson($this->verificationUrl(AccountType::Youth, $user->id, $user->email))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Email verified')
            ->assertJsonPath('data.email', 'youth@example.com')
            ->assertJsonPath('data.already_verified', false);

        $this->assertNotNull($user->fresh()->email_verified_at);
        // Xác thực email không tự duyệt tài khoản.
        $this->assertSame(AccountStatus::Pending, $user->fresh()->status);
    }

    public function test_valid_link_verifies_mentor_email(): void
    {
        $mentor = $this->createMentor();

        $this->getJson($this->verificationUrl(AccountType::Mentor, $mentor->id, $mentor->email))->assertOk();

        $this->assertNotNull($mentor->fresh()->email_verified_at);
    }

    public function test_expired_link_is_refused_with_expired_message(): void
    {
        $user = $this->createUser();
        $url = $this->verificationUrl(AccountType::Youth, $user->id, $user->email);

        $this->travel(24 * 60 + 1)->minutes();

        $this->getJson($url)
            ->assertStatus(410)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'The verification link has expired')
            ->assertJsonPath('errors.link.0', 'expired');

        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_link_still_works_just_before_24_hours(): void
    {
        $user = $this->createUser();
        $url = $this->verificationUrl(AccountType::Youth, $user->id, $user->email);

        $this->travel(24 * 60 - 1)->minutes();

        $this->getJson($url)->assertOk();
    }

    public function test_reopening_link_after_verification_reports_already_verified(): void
    {
        $user = $this->createUser();
        $url = $this->verificationUrl(AccountType::Youth, $user->id, $user->email);
        $this->getJson($url)->assertOk();
        $verifiedAt = $user->fresh()->email_verified_at;

        $this->travel(2)->days();

        $this->getJson($url)
            ->assertOk()
            ->assertJsonPath('message', 'Email already verified')
            ->assertJsonPath('data.already_verified', true);
        $this->assertEquals($verifiedAt, $user->fresh()->email_verified_at);
    }

    public function test_tampered_signature_is_refused(): void
    {
        $user = $this->createUser();
        $url = $this->verificationUrl(AccountType::Youth, $user->id, $user->email).'0';

        $this->getJson($url)
            ->assertForbidden()
            ->assertJsonPath('message', 'The verification link is invalid');
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_link_for_another_email_is_refused(): void
    {
        $user = $this->createUser();

        // Chữ ký đúng nhưng hash không khớp email hiện tại (vd email đã đổi sau khi gửi link).
        $this->getJson($this->verificationUrl(AccountType::Youth, $user->id, 'old@example.com'))->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_link_with_wrong_account_type_or_unknown_id_is_refused(): void
    {
        $user = $this->createUser();

        $this->getJson($this->verificationUrl(AccountType::Mentor, $user->id, $user->email))->assertForbidden();
        $this->getJson($this->verificationUrl(AccountType::Youth, 999999, $user->email))->assertForbidden();
    }

    public function test_malformed_type_or_id_returns_404(): void
    {
        $user = $this->createUser();
        $hash = sha1($user->email);

        // Không khớp ràng buộc route (type chỉ youth/mentor, id phải là số) nên không tới được controller.
        $this->getJson("/api/v1/auth/email/verify/admin/{$user->id}/{$hash}")->assertNotFound();
        $this->getJson("/api/v1/auth/email/verify/youth/abc/{$hash}")->assertNotFound();
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_frontend_url_wraps_signed_api_link(): void
    {
        config(['identity.email_verification.frontend_url' => 'https://game.example.com/verify-email']);
        Notification::fake();
        $user = $this->createUser();

        app(MailEmailVerificationNotifier::class)->sendVerificationLink(AccountType::Youth, $user);

        Notification::assertSentTo($user, VerifyEmailNotification::class, function (VerifyEmailNotification $notification) {
            $this->assertStringStartsWith('https://game.example.com/verify-email?url=', $notification->url);
            parse_str((string) parse_url($notification->url, PHP_URL_QUERY), $query);
            $this->assertStringContainsString('/api/v1/auth/email/verify/youth/', $query['url']);

            return true;
        });
    }

    private function verificationUrl(AccountType $type, int $id, string $email): string
    {
        return URL::temporarySignedRoute(MailEmailVerificationNotifier::VERIFY_ROUTE, Carbon::now()->addDay(), [
            'type' => $type->value,
            'id' => $id,
            'hash' => sha1($email),
        ]);
    }

    private function createUser(): User
    {
        return User::query()->create($this->attributes('youth@example.com'));
    }

    private function createMentor(): Mentor
    {
        return Mentor::query()->create($this->attributes('mentor@example.com'));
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
