<?php

declare(strict_types=1);

namespace App\Module\Identity\Infrastructure\Notification;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email đặt lại mật khẩu, gửi qua queue.
 */
class ResetPasswordNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $url,
        public readonly int $expireMinutes,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Đặt lại mật khẩu - Tay Trong Bàn Tay')
            ->greeting('Xin chào '.($notifiable->full_name ?? '').',')
            ->line('Chúng tôi nhận được yêu cầu đặt lại mật khẩu cho tài khoản của bạn. Bấm nút bên dưới để đặt mật khẩu mới.')
            ->action('Đặt lại mật khẩu', $this->url)
            ->line("Link có hiệu lực trong {$this->expireMinutes} phút.")
            ->line('Nếu bạn không yêu cầu đặt lại mật khẩu, hãy bỏ qua email này, mật khẩu của bạn không thay đổi.');
    }
}
