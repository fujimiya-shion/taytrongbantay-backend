<?php

// Màn "Đăng ký chờ duyệt" trong panel Admin (#101). Dùng: __('identity::pending_registrations.<key>').
return [
    'navigation_label' => 'Đăng ký chờ duyệt',
    'title' => 'Đăng ký chờ duyệt',
    'empty' => 'Không có đăng ký nào đang chờ duyệt',

    'columns' => [
        'full_name' => 'Họ tên',
        'email' => 'Email',
        'account_type' => 'Loại tài khoản',
        'church' => 'Hội thánh',
        'church_id' => 'Hội thánh #:id',
        'birth_date' => 'Ngày sinh',
        'email_verified' => 'Đã xác thực email',
        'created_at' => 'Ngày đăng ký',
    ],

    'filters' => [
        'account_type' => 'Loại tài khoản',
        'church' => 'Hội thánh',
        'church_placeholder' => 'Tên Hội thánh hoặc mã số',
        'created_from' => 'Đăng ký từ ngày',
        'created_until' => 'Đến ngày',
    ],

    'actions' => [
        'approve' => [
            'label' => 'Duyệt',
            'heading' => 'Duyệt đăng ký của :name',
            'approve_as' => 'Duyệt với loại tài khoản',
            'approve_as_help' => 'Đổi loại thì tài khoản được chuyển sang danh sách của loại mới.',
            'parental_consent' => 'Đã có đồng ý của phụ huynh / người giám hộ (giấy lưu tại Hội thánh)',
            'parental_consent_help' => 'Bắt buộc với Thiếu niên dưới :age tuổi. Hệ thống lưu người xác nhận và thời điểm làm bằng chứng.',
            'submit' => 'Duyệt',
            'success' => 'Đã duyệt :name (:type)',
        ],
        'reject' => [
            'label' => 'Từ chối',
            'heading' => 'Từ chối đăng ký của :name',
            'reason' => 'Lý do từ chối',
            'reason_help' => 'Lý do được gửi qua email cho người đăng ký.',
            'submit' => 'Từ chối',
            'success' => 'Đã từ chối đăng ký của :name',
        ],
        'failed' => 'Không thực hiện được',
    ],
];
