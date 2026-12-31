<?php

declare(strict_types=1);

namespace App\Module\Game\Domain\Enum;

/** Loại câu hỏi mà game nhận được (BRD mục 5.2). */
enum QuestionType: string
{
    case TrueFalse = 'true_false';
    case SingleChoice = 'single_choice';
    case WordOrdering = 'word_ordering';
}
