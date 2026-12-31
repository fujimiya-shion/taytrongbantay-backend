<?php

declare(strict_types=1);

namespace App\Module\Catalog\Inbound\Rest\V1\Dto;

use App\Module\Catalog\Domain\Model\Church;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read Church $resource
 */
class ChurchResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'level' => $this->resource->level->value,
            'parent_id' => $this->resource->parent_id,
            'province' => $this->resource->province,
            'ward' => $this->resource->ward,
        ];
    }
}
