<?php

declare(strict_types=1);

namespace App\Module\Identity\Test\Feature;

use App\Module\Identity\Domain\Enum\AccountStatus;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Đăng nhập web game (US-02.04, #102).
 */
class LoginAccountTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'secret1234';

    public function test_login_requires_email_password_and_account_type(): void
    {
        $this->postJson('/api/v1/auth/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password', 'account_type']);
    }

    public function test_unknown_account_type_is_rejected(): void
    {
        $this->login('youth@example.com', self::PASSWORD, 'admin')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['account_type']);
    }

    public function test_same_email_in_both_tables_logs_into_the_requested_account_type(): void
    {
        // users và mentors là 2 bảng riêng: cùng email vẫn có thể tồn tại ở cả hai.
        $user = $this->createUser('same@example.com', AccountStatus::Active);
        $mentor = $this->createMentor('same@example.com', AccountStatus::Active);

        $this->login('same@example.com', self::PASSWORD, 'youth')
            ->assertOk()
            ->assertJsonPath('data.account.id', $user->id)
            ->assertJsonPath('data.account.account_type', 'youth');
        $this->login('same@example.com', self::PASSWORD, 'mentor')
            ->assertOk()
            ->assertJsonPath('data.account.id', $mentor->id)
            ->assertJsonPath('data.account.account_type', 'mentor');
    }

    public function test_wrong_account_type_is_treated_as_invalid_credentials(): void
    {
        $this->createMentor('mentor@example.com', AccountStatus::Active);

        $this->login('mentor@example.com', self::PASSWORD, 'youth')->assertUnauthorized();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_attempt_limit_and_token_name_come_from_config(): void
    {
        config(['identity.login.max_attempts' => 2, 'identity.login.token_name' => 'game-test']);
        $user = $this->createUser('youth@example.com', AccountStatus::Active);

        $this->login('youth@example.com', 'wrong-password')->assertUnauthorized();
        $this->login('youth@example.com', 'wrong-password')->assertUnauthorized();
        $this->login('youth@example.com', self::PASSWORD)->assertTooManyRequests();

        $this->travel(16)->minutes();
        $this->login('youth@example.com', self::PASSWORD)->assertOk();
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'game-test',
        ]);
    }

    public function test_active_youth_receives_token(): void
    {
        $user = $this->createUser('youth@example.com', AccountStatus::Active);

        $response = $this->login('youth@example.com', self::PASSWORD);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.account.email', 'youth@example.com')
            ->assertJsonPath('data.account.account_type', 'youth');
        $this->assertNotEmpty($response->json('data.token'));
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_type' => (new User)->getMorphClass(),
            'tokenable_id' => $user->id,
        ]);
    }

    public function test_active_mentor_receives_token_with_same_credentials(): void
    {
        $mentor = $this->createMentor('mentor@example.com', AccountStatus::Active);

        $response = $this->login('mentor@example.com', self::PASSWORD, 'mentor');

        $response->assertOk()
            ->assertJsonPath('data.account.email', 'mentor@example.com')
            ->assertJsonPath('data.account.account_type', 'mentor');
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_type' => (new Mentor)->getMorphClass(),
            'tokenable_id' => $mentor->id,
        ]);
    }

    public function test_pending_account_is_refused_without_token(): void
    {
        $this->createUser('pending@example.com', AccountStatus::Pending);

        $this->login('pending@example.com', self::PASSWORD)
            ->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Your account is waiting for approval')
            ->assertJsonPath('errors.status.0', 'pending');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_rejected_and_locked_accounts_are_refused(): void
    {
        $this->createUser('rejected@example.com', AccountStatus::Rejected);
        $this->createMentor('locked@example.com', AccountStatus::Locked);

        $this->login('rejected@example.com', self::PASSWORD)
            ->assertForbidden()
            ->assertJsonPath('message', 'Your registration was rejected');
        $this->login('locked@example.com', self::PASSWORD, 'mentor')
            ->assertForbidden()
            ->assertJsonPath('message', 'Your account is locked');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_wrong_password_is_refused(): void
    {
        $this->createUser('youth@example.com', AccountStatus::Active);

        $wrongPassword = $this->login('youth@example.com', 'wrong-password')
            ->assertUnauthorized()
            ->assertJsonPath('success', false);
        $unknownEmail = $this->login('nobody@example.com', self::PASSWORD)
            ->assertUnauthorized();

        // Cùng một thông báo để không lộ email nào đã đăng ký.
        $this->assertSame($wrongPassword->json('message'), $unknownEmail->json('message'));
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_sixth_attempt_within_15_minutes_is_blocked(): void
    {
        $this->createUser('youth@example.com', AccountStatus::Active);

        for ($i = 0; $i < 5; $i++) {
            $this->login('youth@example.com', 'wrong-password')->assertUnauthorized();
        }

        // Lần 6 bị chặn kể cả khi mật khẩu đúng.
        $this->login('youth@example.com', self::PASSWORD)
            ->assertTooManyRequests()
            ->assertJsonPath('message', 'Too many sign-in attempts, please try again later');

        // Hết 15 phút thì được thử lại.
        $this->travel(16)->minutes();
        $this->login('youth@example.com', self::PASSWORD)->assertOk();
    }

    public function test_successful_login_resets_failed_attempts(): void
    {
        $this->createUser('youth@example.com', AccountStatus::Active);

        for ($i = 0; $i < 4; $i++) {
            $this->login('youth@example.com', 'wrong-password')->assertUnauthorized();
        }
        $this->login('youth@example.com', self::PASSWORD)->assertOk();

        for ($i = 0; $i < 4; $i++) {
            $this->login('youth@example.com', 'wrong-password')->assertUnauthorized();
        }
        $this->login('youth@example.com', self::PASSWORD)->assertOk();
    }

    private function login(string $email, string $password, string $accountType = 'youth'): TestResponse
    {
        return $this->postJson('/api/v1/auth/login', ['email' => $email, 'password' => $password, 'account_type' => $accountType]);
    }

    private function createUser(string $email, AccountStatus $status): User
    {
        return User::query()->create($this->accountAttributes($email, $status));
    }

    private function createMentor(string $email, AccountStatus $status): Mentor
    {
        return Mentor::query()->create($this->accountAttributes($email, $status));
    }

    /**
     * @return array<string, mixed>
     */
    private function accountAttributes(string $email, AccountStatus $status): array
    {
        return [
            'full_name' => 'Nguyễn Văn A',
            'email' => $email,
            'password' => self::PASSWORD,
            'church_id' => 1,
            'birth_date' => '2008-05-15',
            'status' => $status,
        ];
    }
}
