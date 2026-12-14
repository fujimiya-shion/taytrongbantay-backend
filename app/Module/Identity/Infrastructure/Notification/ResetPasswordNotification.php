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
            ->subject(__('Đặt lại mật khẩu - :app', ['app' => config('app.name')]))
            ->greeting(__('Xin chào :name,', ['name' => $notifiable->full_name ?? '']))
            ->line(__('Chúng tôi nhận được yêu cầu đặt lại mật khẩu cho tài khoản của bạn. Bấm nút bên dưới để đặt mật khẩu mới.'))
            ->action(__('Đặt lại mật khẩu'), $this->url)
            ->line(__('Link có hiệu lực trong :minutes phút.', ['minutes' => $this->expireMinutes]))
            ->line(__('Nếu bạn không yêu cầu đặt lại mật khẩu, hãy bỏ qua email này, mật khẩu của bạn không thay đổi.'));
    }
}
