<?php

declare(strict_types=1);

// Import danh sách Hội thánh (#111). Dùng: __('catalog::church_import.<key>').
return [
    'summary' => 'Thêm mới :created, cập nhật :updated, không đổi :unchanged, dòng lỗi :invalid.',

    'columns' => [
        'row' => 'Dòng',
        'error' => 'Lỗi',
    ],

    'file' => [
        'unreadable' => 'Không đọc được file.',
        'unsupported_type' => 'Chỉ hỗ trợ file .csv hoặc .xlsx.',
        'not_utf8' => 'File phải được lưu ở bảng mã UTF-8.',
        'missing_columns' => 'File thiếu cột: :columns.',
    ],

    'row' => [
        'required' => 'Thiếu :column.',
        'too_long' => ':column dài quá :max ký tự.',
        'invalid_level' => 'Cấp không hợp lệ, phải là Chi hội, Hội nhánh hoặc Điểm nhóm.',
        'duplicate_source_ref' => 'source_ref trùng với dòng :row.',
        'congregation_has_parent' => 'Chi hội không được có chi hội cha.',
        'unknown_parent' => 'Không tìm thấy chi hội cha ":parent".',
        'parent_not_congregation' => 'Hội thánh cha ":parent" không phải là chi hội.',
    ],
];
