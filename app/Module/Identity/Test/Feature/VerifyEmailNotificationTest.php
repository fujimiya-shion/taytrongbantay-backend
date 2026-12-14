<?php

declare(strict_types=1);

namespace App\Module\Identity\Test\Feature;

use App\Module\Identity\Domain\Enum\AccountStatus;
use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Model\User;
use App\Module\Identity\Domain\Port\Out\Notification\EmailVerificationNotifierInterface;
use App\Module\Identity\Infrastructure\Notification\VerifyEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Nội dung email xác thực lấy từ file ngôn ngữ, thời hạn link lấy từ config (#98).
 */
class VerifyEmailNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_mail_text_comes_from_the_current_locale(): void
    {
        $user = new User(['full_name' => 'Nguyễn Văn A']);
        $notification = new VerifyEmailNotification('https://example.com/verify', 24);

        app()->setLocale('vi');
        $vi = $notification->toMail($user);
        $this->assertSame('Xác thực email - Tay Trong Bàn Tay', $vi->subject);
        $this->assertSame('Xin chào Nguyễn Văn A,', $vi->greeting);
        $this->assertSame('Xác thực email', $vi->actionText);
        $this->assertContains('Link có hiệu lực trong 24 giờ.', $vi->outroLines);

        app()->setLocale('en');
        $en = $notification->toMail($user);
        $this->assertSame('Verify your email - Tay Trong Bàn Tay', $en->subject);
        $this->assertContains('This link is valid for 24 hours.', $en->outroLines);
    }

    public function test_link_lifetime_comes_from_config(): void
    {
        Notification::fake();
        config(['identity.email_verification.expire_minutes' => 120]);
        $user = User::query()->create([
            'full_name' => 'Nguyễn Văn A',
            'email' => 'youth@example.com',
            'password' => 'secret1234',
            'church_id' => 1,
            'birth_date' => '2008-05-15',
            'status' => AccountStatus::Pending,
        ]);

        app(EmailVerificationNotifierInterface::class)->sendVerificationLink(AccountType::Youth, $user);

        Notification::assertSentTo($user, VerifyEmailNotification::class, function (VerifyEmailNotification $notification) {
            return $notification->expireHours === 2 && str_contains($notification->url, '/youth/');
        });
    }
}
