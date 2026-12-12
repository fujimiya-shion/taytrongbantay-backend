<?php

declare(strict_types=1);

namespace App\Module\Identity\Infrastructure\Notification;

use App\Module\Identity\Domain\Enum\AccountType;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email báo đăng ký đã được duyệt (#100), gửi qua queue.
 * Nội dung lấy từ Infrastructure/Lang/{locale}/registration_review.php theo APP_LOCALE.
 */
class RegistrationApprovedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        // Loại tài khoản Admin đã chọn khi duyệt.
        public readonly AccountType $accountType,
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
            ->subject(__('identity::registration_review.approved.subject', ['app' => $app]))
            ->greeting(__('identity::registration_review.greeting', ['name' => $notifiable->full_name ?? '']))
            ->line(__('identity::registration_review.approved.intro', ['app' => $app]))
            ->line(__('identity::registration_review.approved.account_type', [
                'type' => __('identity::registration_review.account_types.'.$this->accountType->value),
            ]))
            ->line(__('identity::registration_review.approved.sign_in'));
    }
}
