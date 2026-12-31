<?php

declare(strict_types=1);

// Màn Game trong panel /admin (US-03.04 #45).
return [
    'label' => 'game',
    'plural_label' => 'Game',
    'edit_heading' => 'Cấu hình mặc định: :name',
    'seconds' => 'giây',
    'answer_count' => ':type (:count đáp án)',
    'columns' => [
        'name' => 'Game',
        'input_type' => 'Nhận diện',
        'question_types' => 'Loại câu hỏi',
    ],
    'input_types' => [
        'face' => 'Khuôn mặt',
        'hand' => 'Bàn tay',
    ],
    'question_types' => [
        'true_false' => 'Đúng / Sai',
        'single_choice' => 'Chọn 1 đáp án',
        'word_ordering' => 'Ghép từ',
    ],
    'config' => [
        'time_per_question' => 'Thời gian mỗi câu',
        'lives' => 'Số mạng',
        'shuffle_questions' => 'Trộn câu hỏi',
        'shuffle_answers' => 'Trộn đáp án',
        'sound' => 'Âm thanh',
    ],
];
