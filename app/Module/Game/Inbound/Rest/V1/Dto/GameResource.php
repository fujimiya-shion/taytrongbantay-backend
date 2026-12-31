<?php

declare(strict_types=1);

namespace App\Module\Game\Inbound\Rest\V1\Dto;

use App\Module\Game\Domain\Model\Game;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read Game $resource
 */
class GameResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'code' => $this->resource->code->value,
            'name' => $this->resource->name,
            'input_type' => $this->resource->input_type->value,
            'supported_question_types' => $this->resource->supported_question_types,
            'default_config' => $this->resource->default_config,
        ];
    }
}
