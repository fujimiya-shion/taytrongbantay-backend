<?php

declare(strict_types=1);

namespace App\Module\Game\Domain\Enum;

/** 4 game của giai đoạn 1 (BRD mục 4). FE dùng `code` để chọn màn chơi tương ứng. */
enum GameCode: string
{
    case HeadTilt = 'head_tilt';
    case FruitSlash = 'fruit_slash';
    case FingerCount = 'finger_count';
    case FlyingWords = 'flying_words';
}
