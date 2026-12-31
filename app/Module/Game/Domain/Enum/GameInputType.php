<?php

declare(strict_types=1);

namespace App\Module\Game\Domain\Enum;

enum GameInputType: string
{
    case Face = 'face';
    case Hand = 'hand';
}
