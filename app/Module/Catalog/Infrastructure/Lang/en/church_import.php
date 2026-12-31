<?php

declare(strict_types=1);

// Church list import (#111). Usage: __('catalog::church_import.<key>').
return [
    'summary' => ':created created, :updated updated, :unchanged unchanged, :invalid invalid rows.',

    'columns' => [
        'row' => 'Row',
        'error' => 'Error',
    ],

    'file' => [
        'unreadable' => 'The file could not be read.',
        'unsupported_type' => 'Only .csv and .xlsx files are supported.',
        'not_utf8' => 'The file must be saved with UTF-8 encoding.',
        'missing_columns' => 'The file is missing columns: :columns.',
    ],

    'row' => [
        'required' => 'Missing :column.',
        'too_long' => ':column is longer than :max characters.',
        'invalid_level' => 'Invalid level, expected chi_hoi, hoi_nhanh or diem_nhom.',
        'duplicate_source_ref' => 'Duplicate source_ref, already used on row :row.',
        'congregation_has_parent' => 'A congregation (chi_hoi) cannot have a parent.',
        'unknown_parent' => 'Unknown parent congregation ":parent".',
        'parent_not_congregation' => 'Parent ":parent" is not a congregation (chi_hoi).',
    ],
];
