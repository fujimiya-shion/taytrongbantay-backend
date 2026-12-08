<?php

declare(strict_types=1);

namespace App\Module\Identity\Infrastructure\Notification;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email xác thực, gửi qua queue.
 */
class VerifyEmailNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $url,
        public readonly int $expireHours,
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
            ->subject('Xác thực email - Tay Trong Bàn Tay')
            ->greeting('Xin chào '.($notifiable->full_name ?? '').',')
            ->line('Cảm ơn bạn đã đăng ký tài khoản Tay Trong Bàn Tay. Bấm nút bên dưới để xác thực email của bạn.')
            ->action('Xác thực email', $this->url)
            ->line("Link có hiệu lực trong {$this->expireHours} giờ.")
            ->line('Nếu bạn không đăng ký tài khoản, hãy bỏ qua email này.');
    }
}
