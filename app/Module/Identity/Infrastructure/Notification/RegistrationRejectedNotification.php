<?php

declare(strict_types=1);

namespace App\Module\Identity\Infrastructure\Notification;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email báo đăng ký bị từ chối kèm lý do (#100), gửi qua queue.
 * Nội dung lấy từ Infrastructure/Lang/{locale}/registration_review.php theo APP_LOCALE.
 */
class RegistrationRejectedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        // Lý do Admin nhập (đã trim).
        public readonly string $reason,
    ) {
        // Nơi gọi có bọc transaction thì chỉ đưa vào queue sau khi commit.
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $app = (string) config('app.name');

        return (new MailMessage)
            ->subject(__('identity::registration_review.rejected.subject', ['app' => $app]))
            ->greeting(__('identity::registration_review.greeting', ['name' => $notifiable->full_name ?? '']))
            ->line(__('identity::registration_review.rejected.intro', ['app' => $app]))
            ->line(__('identity::registration_review.rejected.reason', ['reason' => $this->reason]));
    }
}
