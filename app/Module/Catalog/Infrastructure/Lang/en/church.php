<?php

declare(strict_types=1);

// Churches screen (#113). Usage: __('catalog::church.<key>').
return [
    'label' => 'Church',
    'plural_label' => 'Churches',
    'fields' => [
        'name' => 'Name',
        'level' => 'Level',
        'parent' => 'Parent congregation',
        'province' => 'Province/city',
        'ward' => 'Ward/commune',
        'is_active' => 'Visible',
        'source_ref' => 'Source reference',
    ],
    'levels' => [
        'chi_hoi' => 'Congregation',
        'hoi_nhanh' => 'Branch',
        'diem_nhom' => 'Meeting point',
    ],
    'hide' => 'Hide',
    'hide_confirm' => 'A hidden church is no longer in the registration list. Accounts already in this church are unchanged.',
    'hidden' => 'Church hidden',
    'show' => 'Show again',
    'shown' => 'Church visible again',
    'errors' => [
        'parent_is_itself' => 'A church cannot be its own parent congregation.',
        'has_children' => 'This congregation has branches or meeting points, so its level cannot be changed.',
    ],
];
