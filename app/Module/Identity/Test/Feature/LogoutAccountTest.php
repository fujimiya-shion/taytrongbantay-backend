<?php

declare(strict_types=1);

namespace App\Module\Identity\Test\Feature;

use App\Module\Identity\Domain\Enum\AccountStatus;
use App\Module\Identity\Domain\Model\Mentor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Đăng xuất web game (US-02.04, #102).
 */
class LogoutAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_logout_revokes_current_token(): void
    {
        $mentor = Mentor::query()->create([
            'full_name' => 'Trần Minh Anh',
            'email' => 'mentor@example.com',
            'password' => 'secret1234',
            'church_id' => 1,
            'birth_date' => '1995-10-20',
            'status' => AccountStatus::Active,
        ]);
        $current = $mentor->createToken('game')->plainTextToken;
        $otherDevice = $mentor->createToken('game')->plainTextToken;

        $this->withToken($current)->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseCount('personal_access_tokens', 1);

        // Guard nhớ user giữa các request trong cùng một test: xoá để request sau xác thực lại từ đầu.
        $this->app['auth']->forgetGuards();
        $this->withToken($current)->postJson('/api/v1/auth/logout')->assertUnauthorized();

        // Token của thiết bị khác vẫn dùng được.
        $this->app['auth']->forgetGuards();
        $this->withToken($otherDevice)->postJson('/api/v1/auth/logout')->assertOk();
    }

    public function test_logout_requires_authentication(): void
    {
        $this->postJson('/api/v1/auth/logout')->assertUnauthorized();
    }

    public function test_expired_token_is_rejected(): void
    {
        config(['sanctum.expiration' => 60]);
        $mentor = Mentor::query()->create([
            'full_name' => 'Trần Minh Anh',
            'email' => 'mentor@example.com',
            'password' => 'secret1234',
            'church_id' => 1,
            'birth_date' => '1995-10-20',
            'status' => AccountStatus::Active,
        ]);
        $token = $mentor->createToken('game')->plainTextToken;

        // Token hết hạn theo sanctum.expiration (#88): phải đăng nhập lại.
        $this->travel(61)->minutes();

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertUnauthorized();
    }
}
