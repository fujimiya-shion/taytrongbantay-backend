<?php

declare(strict_types=1);

// Màn Hội thánh (#113). Dùng: __('catalog::church.<key>').
return [
    'label' => 'Hội thánh',
    'plural_label' => 'Hội thánh',
    'fields' => [
        'name' => 'Tên',
        'level' => 'Cấp',
        'parent' => 'Chi hội cha',
        'province' => 'Tỉnh/thành',
        'ward' => 'Phường/xã',
        'is_active' => 'Đang hiện',
        'source_ref' => 'Mã nguồn',
    ],
    'levels' => [
        'chi_hoi' => 'Chi hội',
        'hoi_nhanh' => 'Hội nhánh',
        'diem_nhom' => 'Điểm nhóm',
    ],
    'hide' => 'Ẩn',
    'hide_confirm' => 'Hội thánh bị ẩn không còn trong danh sách đăng ký. Tài khoản đang thuộc Hội thánh này không thay đổi.',
    'hidden' => 'Đã ẩn Hội thánh',
    'show' => 'Hiện lại',
    'shown' => 'Đã hiện lại Hội thánh',
    'errors' => [
        'parent_is_itself' => 'Hội thánh không thể là chi hội cha của chính mình.',
        'has_children' => 'Chi hội đang có hội nhánh hoặc điểm nhóm trực thuộc nên không đổi cấp được.',
    ],
];
