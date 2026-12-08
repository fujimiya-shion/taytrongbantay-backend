<?php

return [
    'name' => 'Identity',

    'email_verification' => [
        // Link xác thực email hết hạn sau 24 giờ (US-02.02 #34).
        'expire_minutes' => 60 * 24,
        // Trang frontend xử lý link xác thực. Có giá trị thì link trong email là
        // <frontend_url>?url=<link API đã ký>; để trống thì link trỏ thẳng vào API.
        'frontend_url' => env('EMAIL_VERIFICATION_FRONTEND_URL'),
    ],
];
