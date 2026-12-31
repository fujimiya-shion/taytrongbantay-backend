<?php

declare(strict_types=1);

// Import danh sách Hội thánh (#111). Dùng: __('catalog::church_import.<key>').
return [
    'summary' => 'Thêm mới :created, cập nhật :updated, không đổi :unchanged, dòng lỗi :invalid.',

    'columns' => [
        'row' => 'Dòng',
        'error' => 'Lỗi',
    ],

    'page' => [
        'title' => 'Import Hội thánh',
        'upload' => 'Tải file lên',
        'file' => 'File danh sách Hội thánh',
        'file_help' => 'File .csv (UTF-8) hoặc .xlsx, tối đa 5 MB. Hội thánh đã có trong hệ thống sẽ được cập nhật theo file.',
        'queued' => 'Đã nhận file, đang import.',
        'processing' => 'Đang import, trang sẽ tự cập nhật khi xong.',
        'failed' => 'Import thất bại, chưa có dữ liệu nào được ghi. Hãy thử tải file lên lại.',
        'empty' => 'Chưa có lần import nào',
        'no_invalid_rows' => 'Không có dòng lỗi',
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
