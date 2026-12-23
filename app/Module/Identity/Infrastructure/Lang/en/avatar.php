<?php

declare(strict_types=1);

// Ảnh đại diện (US-02.14 #212): lỗi API và màn hồ sơ trong hai panel Filament.
return [
    'title' => 'My avatar',
    'current' => 'Current avatar',
    'upload' => 'New avatar',
    'help' => 'JPG, PNG or WebP, up to 2 MB. The image is cropped to a square.',
    'column' => 'Avatar',
    'remove' => 'Remove avatar',
    'remove_confirm' => 'The account will show the default avatar.',
    'removed' => 'Avatar removed',
    'errors' => [
        'unreadable' => 'The avatar must be a valid JPG, PNG or WebP image.',
        'too_many_pixels' => 'The avatar image is too large (25 megapixels at most).',
    ],
];
