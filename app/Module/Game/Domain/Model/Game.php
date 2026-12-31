<?php

declare(strict_types=1);

namespace App\Module\Game\Domain\Model;

use App\Core\Model\BaseModel;
use App\Module\Game\Domain\Enum\GameCode;
use App\Module\Game\Domain\Enum\GameInputType;

class Game extends BaseModel
{
    protected $table = 'games';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'input_type',
        'supported_question_types',
        'default_config',
    ];

    protected function casts(): array
    {
        return [
            'code' => GameCode::class,
            'input_type' => GameInputType::class,
            'supported_question_types' => 'array',
            'default_config' => 'array',
        ];
    }
}
