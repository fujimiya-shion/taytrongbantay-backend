<?php

return [
    'name' => 'Identity',

    // Panel Filament của ACHD (guard `mentor`), US-02.09 #40.
    'mentor_panel' => [
        'path' => env('MENTOR_PANEL_PATH', 'mentor'),
    ],

    // Đăng nhập web game (#102).
    'login' => [
        // Sai quá số lần này trong khoảng decay_seconds (theo email + loại tài khoản + IP) thì bị chặn tạm.
        'max_attempts' => (int) env('IDENTITY_LOGIN_MAX_ATTEMPTS', 5),
        'decay_seconds' => (int) env('IDENTITY_LOGIN_DECAY_SECONDS', 900),
        // Tên token Sanctum cấp khi đăng nhập web game.
        'token_name' => env('IDENTITY_LOGIN_TOKEN_NAME', 'game'),
    ],

    // Đồng ý của phụ huynh khi duyệt Thiếu niên (US-02.10 #41, DEC-05 #16).
    'parental_consent' => [
        // Thiếu niên dưới số tuổi này (tính theo ngày sinh lúc duyệt) phải có đồng ý của phụ huynh mới duyệt được.
        'adult_age' => (int) env('IDENTITY_ADULT_AGE', 18),
    ],

    'email_verification' => [
        // Số phút link xác thực email còn hiệu lực, mặc định 24 giờ (US-02.02 #34).
        'expire_minutes' => (int) env('EMAIL_VERIFICATION_EXPIRE_MINUTES', 60 * 24),
        // Trang frontend xử lý link xác thực. Có giá trị thì link trong email là
        // <frontend_url>?url=<link API đã ký>; để trống thì link trỏ thẳng vào API.
        'frontend_url' => env('EMAIL_VERIFICATION_FRONTEND_URL'),
        // Gửi lại email xác thực: tối đa max_attempts lần trong decay_seconds (theo email + loại tài khoản + IP).
        'resend' => [
            'max_attempts' => (int) env('EMAIL_VERIFICATION_RESEND_MAX_ATTEMPTS', 3),
            'decay_seconds' => (int) env('EMAIL_VERIFICATION_RESEND_DECAY_SECONDS', 900),
        ],
    ],

    'password_reset' => [
        // Trang frontend nhận link đặt lại mật khẩu: <frontend_url>?token=...&email=...
        // Để trống thì link trỏ tới <APP_URL>/reset-password.
        // Thời hạn link (60 phút) và giãn cách giữa hai lần yêu cầu (60 giây) nằm ở auth.passwords.* (config/auth.php).
        'frontend_url' => env('PASSWORD_RESET_FRONTEND_URL'),
    ],
];
