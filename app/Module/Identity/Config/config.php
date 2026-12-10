<?php

return [
    'name' => 'Identity',

    'password_reset' => [
        // Trang frontend nhận link đặt lại mật khẩu: <frontend_url>?token=...&email=...
        // Để trống thì link trỏ tới <APP_URL>/reset-password.
        // Thời hạn link (60 phút) và giãn cách giữa hai lần yêu cầu (60 giây) nằm ở auth.passwords.* (config/auth.php).
        'frontend_url' => env('PASSWORD_RESET_FRONTEND_URL'),
    ],
];
