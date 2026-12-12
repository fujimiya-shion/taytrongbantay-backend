<?php

return [
    'name' => 'Identity',

    // Đăng nhập web game (#102).
    'login' => [
        // Sai quá số lần này trong khoảng decay_seconds (theo email + loại tài khoản + IP) thì bị chặn tạm.
        'max_attempts' => (int) env('IDENTITY_LOGIN_MAX_ATTEMPTS', 5),
        'decay_seconds' => (int) env('IDENTITY_LOGIN_DECAY_SECONDS', 900),
        // Tên token Sanctum cấp khi đăng nhập web game.
        'token_name' => env('IDENTITY_LOGIN_TOKEN_NAME', 'game'),
    ],
];
