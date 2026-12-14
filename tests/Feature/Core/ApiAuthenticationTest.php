<?php

declare(strict_types=1);

namespace Tests\Feature\Core;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Middleware auth:sanctum cho /api/v1 và CORS (US-01.01 #27, task #88).
 * Chưa có endpoint thật nào cần đăng nhập nên test dựng một route tạm dưới /api/v1.
 * Token hợp lệ / bị thu hồi / hết hạn được test cùng API đăng nhập (#102), nơi model có HasApiTokens.
 */
class ApiAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private const PROTECTED_URL = '/api/v1/__test/protected';

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['api', 'auth:sanctum'])->get(self::PROTECTED_URL, fn () => ['ok' => true]);
    }

    public function test_missing_token_returns_json_401(): void
    {
        $this->getJson(self::PROTECTED_URL)
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Unauthenticated.']);
    }

    public function test_missing_token_without_accept_header_still_returns_json_401(): void
    {
        // API không có route 'login': trước khi cấu hình redirectGuestsTo, trường hợp này trả 500.
        $this->get(self::PROTECTED_URL)
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Unauthenticated.']);
    }

    public function test_invalid_token_returns_json_401(): void
    {
        foreach (['not-a-token', '1|'.str_repeat('a', 40), '999999|wrong-secret'] as $token) {
            $this->withToken($token)
                ->getJson(self::PROTECTED_URL)
                ->assertUnauthorized()
                ->assertExactJson(['message' => 'Unauthenticated.']);
        }
    }

    public function test_public_routes_do_not_require_token(): void
    {
        // Đăng ký là công khai: thiếu dữ liệu thì 422 (validate), không phải 401.
        $this->postJson('/api/v1/auth/register', [])->assertUnprocessable();
    }

    public function test_cors_allows_only_frontend_origins(): void
    {
        config(['cors.allowed_origins' => ['https://game.example.com', 'https://staging.example.com']]);

        $this->preflight('https://game.example.com')
            ->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'https://game.example.com');

        $this->preflight('https://staging.example.com')
            ->assertHeader('Access-Control-Allow-Origin', 'https://staging.example.com');

        $this->preflight('https://evil.example.com')
            ->assertHeaderMissing('Access-Control-Allow-Origin');
    }

    private function preflight(string $origin): TestResponse
    {
        return $this->options(self::PROTECTED_URL, [], [
            'Origin' => $origin,
            'Access-Control-Request-Method' => 'GET',
            'Access-Control-Request-Headers' => 'Authorization',
        ]);
    }
}
