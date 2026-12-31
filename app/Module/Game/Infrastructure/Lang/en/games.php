<?php

declare(strict_types=1);

// Màn Game trong panel /admin (US-03.04 #45).
return [
    'label' => 'game',
    'plural_label' => 'Games',
    'edit_heading' => 'Default configuration: :name',
    'seconds' => 'seconds',
    'answer_count' => ':type (:count answers)',
    'columns' => [
        'name' => 'Game',
        'input_type' => 'Input',
        'question_types' => 'Question types',
    ],
    'input_types' => [
        'face' => 'Face',
        'hand' => 'Hand',
    ],
    'question_types' => [
        'true_false' => 'True / False',
        'single_choice' => 'Single choice',
        'word_ordering' => 'Word ordering',
    ],
    'config' => [
        'time_per_question' => 'Time per question',
        'lives' => 'Lives',
        'shuffle_questions' => 'Shuffle questions',
        'shuffle_answers' => 'Shuffle answers',
        'sound' => 'Sound',
    ],
];
