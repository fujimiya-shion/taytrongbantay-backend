<?php

declare(strict_types=1);

namespace App\Module\Identity\Infrastructure\Notification;

use App\Module\Identity\Domain\Enum\AccountType;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email báo kết quả duyệt đăng ký (#100), gửi qua queue.
 */
class RegistrationResultNotification extends Notification implements ShouldQueue
{
    use Queueable;

    private function __construct(
        public readonly bool $approved,
        public readonly ?AccountType $accountType = null,
        public readonly ?string $reason = null,
    ) {
        // Nơi gọi có bọc transaction thì chỉ đưa vào queue sau khi commit.
        $this->afterCommit();
    }

    public static function approved(AccountType $accountType): self
    {
        return new self(approved: true, accountType: $accountType);
    }

    public static function rejected(string $reason): self
    {
        return new self(approved: false, reason: $reason);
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
        $mail = (new MailMessage)->greeting('Xin chào '.($notifiable->full_name ?? '').',');

        if ($this->approved) {
            $accountTypeLabel = match ($this->accountType) {
                AccountType::Mentor => 'Anh Chị Hướng Dẫn (ACHD)',
                default => 'Thiếu niên',
            };

            return $mail
                ->subject('Tài khoản đã được duyệt - Tay Trong Bàn Tay')
                ->line('Đăng ký tài khoản Tay Trong Bàn Tay của bạn đã được duyệt.')
                ->line("Loại tài khoản: {$accountTypeLabel}.")
                ->line('Bạn có thể đăng nhập bằng email và mật khẩu đã đăng ký.');
        }

        return $mail
            ->subject('Đăng ký chưa được duyệt - Tay Trong Bàn Tay')
            ->line('Rất tiếc, đăng ký tài khoản Tay Trong Bàn Tay của bạn chưa được duyệt.')
            ->line("Lý do: {$this->reason}");
    }
}
