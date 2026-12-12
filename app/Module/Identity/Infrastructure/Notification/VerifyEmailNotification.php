<?php

declare(strict_types=1);

namespace App\Module\Identity\Infrastructure\Notification;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email xác thực, gửi qua queue. Nội dung lấy từ Infrastructure/Lang/{locale}/verify_email.php theo APP_LOCALE.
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
            ->subject(__('identity::verify_email.subject'))
            ->greeting(__('identity::verify_email.greeting', ['name' => $notifiable->full_name ?? '']))
            ->line(__('identity::verify_email.intro'))
            ->action(__('identity::verify_email.action'), $this->url)
            ->line(__('identity::verify_email.expires', ['hours' => $this->expireHours]))
            ->line(__('identity::verify_email.ignore'));
    }
}
