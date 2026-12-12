<?php

declare(strict_types=1);

namespace App\Module\Identity\Test\Feature;

use App\Module\Identity\Domain\Enum\AccountStatus;
use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class ResetPasswordTest extends TestCase
{
    use RefreshDatabase;

    private const OLD_PASSWORD = 'old-password-1';

    private const NEW_PASSWORD = 'new-password-2';

    private function createMentor(string $email): Mentor
    {
        return Mentor::query()->create([
            'full_name' => 'Trần Minh Anh',
            'email' => $email,
            'birth_date' => '1995-10-20',
            'status' => AccountStatus::Active,
            'password' => self::OLD_PASSWORD,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function reset(
        string $email,
        string $token,
        AccountType $accountType = AccountType::Youth,
        array $overrides = [],
    ) {
        return $this->postJson('/api/v1/auth/reset-password', array_merge([
            'token' => $token,
            'email' => $email,
            'account_type' => $accountType->value,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ], $overrides));
    }

    public function test_youth_can_set_a_new_password_with_a_valid_token(): void
    {
        $user = User::factory()->create(['email' => 'youth@example.com', 'password' => self::OLD_PASSWORD]);
        $token = Password::broker('users')->createToken($user);

        $this->reset('youth@example.com', $token, AccountType::Youth)
            ->assertOk()
            ->assertJsonPath('message', 'Password has been reset');

        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->fresh()->password));
        $this->assertFalse(Hash::check(self::OLD_PASSWORD, $user->fresh()->password));
        $this->assertDatabaseMissing('user_password_reset_tokens', ['email' => 'youth@example.com']);
    }

    public function test_mentor_can_set_a_new_password_with_a_valid_token(): void
    {
        $mentor = $this->createMentor('mentor@example.com');
        $token = Password::broker('mentors')->createToken($mentor);

        $this->reset('mentor@example.com', $token, AccountType::Mentor)->assertOk();

        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $mentor->fresh()->password));
        $this->assertDatabaseMissing('mentor_password_reset_tokens', ['email' => 'mentor@example.com']);
    }

    public function test_same_email_resets_only_the_specified_account_type_and_tokens_are_isolated(): void
    {
        $user = User::factory()->create(['email' => 'shared@example.com', 'password' => self::OLD_PASSWORD]);
        $mentor = $this->createMentor('shared@example.com');
        $userToken = Password::broker('users')->createToken($user);

        // Token của User không dùng được cho Mentor dù trùng email.
        $this->reset('shared@example.com', $userToken, AccountType::Mentor)->assertUnprocessable();
        $this->assertTrue(Hash::check(self::OLD_PASSWORD, $mentor->fresh()->password));

        // Reset cho Youth chỉ đổi mật khẩu User, giữ nguyên mật khẩu Mentor.
        $this->reset('shared@example.com', $userToken, AccountType::Youth)->assertOk();
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->fresh()->password));
        $this->assertTrue(Hash::check(self::OLD_PASSWORD, $mentor->fresh()->password));
    }

    public function test_token_can_only_be_used_once(): void
    {
        $user = User::factory()->create(['email' => 'youth@example.com']);
        $token = Password::broker('users')->createToken($user);

        $this->reset('youth@example.com', $token)->assertOk();

        $this->reset('youth@example.com', $token, AccountType::Youth, [
            'password' => 'another-password-3',
            'password_confirmation' => 'another-password-3',
        ])->assertUnprocessable()->assertJsonValidationErrors('token');
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->fresh()->password));
    }

    public function test_wrong_token_is_rejected_and_password_is_unchanged(): void
    {
        $user = User::factory()->create(['email' => 'youth@example.com', 'password' => self::OLD_PASSWORD]);
        Password::broker('users')->createToken($user);

        $this->reset('youth@example.com', 'not-the-real-token')
            ->assertUnprocessable()
            ->assertJsonPath('message', 'The password reset link is invalid or has expired');

        $this->assertTrue(Hash::check(self::OLD_PASSWORD, $user->fresh()->password));
    }

    public function test_token_expires_after_60_minutes(): void
    {
        $user = User::factory()->create(['email' => 'youth@example.com', 'password' => self::OLD_PASSWORD]);
        $token = Password::broker('users')->createToken($user);

        $this->travel(61)->minutes();

        $this->reset('youth@example.com', $token)->assertUnprocessable();
        $this->assertTrue(Hash::check(self::OLD_PASSWORD, $user->fresh()->password));
    }

    public function test_token_is_still_valid_just_before_it_expires(): void
    {
        $user = User::factory()->create(['email' => 'youth@example.com']);
        $token = Password::broker('users')->createToken($user);

        $this->travel(59)->minutes();

        $this->reset('youth@example.com', $token)->assertOk();
    }

    public function test_unknown_email_gets_the_same_error_as_a_wrong_token(): void
    {
        $user = User::factory()->create(['email' => 'youth@example.com']);
        $token = Password::broker('users')->createToken($user);

        $wrongToken = $this->reset('youth@example.com', 'wrong');
        $unknownEmail = $this->reset('nobody@example.com', $token);

        $unknownEmail->assertUnprocessable();
        $this->assertSame($wrongToken->getContent(), $unknownEmail->getContent());
    }

    public function test_youth_token_cannot_reset_another_account(): void
    {
        $user = User::factory()->create(['email' => 'youth@example.com']);
        $mentor = $this->createMentor('mentor@example.com');
        $token = Password::broker('users')->createToken($user);

        $this->reset('mentor@example.com', $token, AccountType::Mentor)->assertUnprocessable();

        $this->assertTrue(Hash::check(self::OLD_PASSWORD, $mentor->fresh()->password));
    }

    public function test_new_password_and_account_type_are_validated(): void
    {
        $user = User::factory()->create(['email' => 'youth@example.com', 'password' => self::OLD_PASSWORD]);
        $token = Password::broker('users')->createToken($user);

        $this->reset('youth@example.com', $token, AccountType::Youth, ['password' => 'short', 'password_confirmation' => 'short'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->reset('youth@example.com', $token, AccountType::Youth, ['password_confirmation' => 'does-not-match'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->postJson('/api/v1/auth/reset-password', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['token', 'email', 'account_type', 'password']);

        // Lỗi validate không làm mất token: vẫn dùng được sau khi sửa lại.
        $this->assertTrue(Hash::check(self::OLD_PASSWORD, $user->fresh()->password));
        $this->reset('youth@example.com', $token)->assertOk();
    }

    public function test_reset_revokes_all_sanctum_tokens(): void
    {
        if (! method_exists(User::class, 'tokens')) {
            $this->markTestSkipped('Cần Sanctum và trait HasApiTokens trên User/Mentor (#88, #102).');
        }

        $user = User::factory()->create(['email' => 'youth@example.com']);
        $user->createToken('phone');
        $user->createToken('laptop');
        $other = User::factory()->create();
        $other->createToken('phone');
        $token = Password::broker('users')->createToken($user);

        $this->reset('youth@example.com', $token)->assertOk();

        $this->assertSame(0, $user->tokens()->count());
        $this->assertSame(1, $other->tokens()->count());
    }
}
