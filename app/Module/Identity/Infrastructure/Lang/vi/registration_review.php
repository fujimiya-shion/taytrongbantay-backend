<?php

// Duyệt / từ chối đăng ký (#100). Dùng: __('identity::registration_review.<key>').
return [
    'account_types' => [
        'youth' => 'Thiếu niên',
        'mentor' => 'Anh Chị Hướng Dẫn (ACHD)',
    ],

    'account_statuses' => [
        'pending' => 'chờ duyệt',
        'active' => 'hoạt động',
        'rejected' => 'bị từ chối',
        'locked' => 'bị khóa',
    ],

    'greeting' => 'Xin chào :name,',

    'approved' => [
        'subject' => 'Tài khoản đã được duyệt - :app',
        'intro' => 'Đăng ký tài khoản :app của bạn đã được duyệt.',
        'account_type' => 'Loại tài khoản: :type.',
        'sign_in' => 'Bạn có thể đăng nhập bằng email và mật khẩu đã đăng ký.',
    ],

    'rejected' => [
        'subject' => 'Đăng ký chưa được duyệt - :app',
        'intro' => 'Rất tiếc, đăng ký tài khoản :app của bạn chưa được duyệt.',
        'reason' => 'Lý do: :reason',
    ],

    'errors' => [
        'not_pending' => 'Chỉ duyệt hoặc từ chối được tài khoản đang chờ duyệt',
        'not_pending_status' => 'Tài khoản đang ở trạng thái :status.',
        'reason_required' => 'Từ chối đăng ký cần có lý do',
        'reason_field_required' => 'Vui lòng nhập lý do.',
        'email_conflict' => 'Đã có tài khoản :type dùng email này',
        'email_conflict_field' => 'Email này đã được dùng cho một tài khoản :type.',
        'parental_consent_required' => 'Thiếu niên dưới :age tuổi cần xác nhận có đồng ý của phụ huynh trước khi duyệt',
        'parental_consent_field_required' => 'Hãy xác nhận phụ huynh / người giám hộ đã đồng ý.',
    ],
];
