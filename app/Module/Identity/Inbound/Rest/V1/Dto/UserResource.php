<?php

declare(strict_types=1);

namespace App\Module\Identity\Inbound\Rest\V1\Dto;

use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Model\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read User $resource
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'full_name' => $this->resource->full_name,
            'email' => $this->resource->email,
            'account_type' => AccountType::Youth->value,
            'church_id' => $this->resource->church_id,
            'church_other' => $this->resource->church_other,
            'birth_date' => $this->resource->birth_date?->format('d/m/Y'),
            'status' => $this->resource->status->value,
            // null: FE hiện ảnh mặc định theo chữ cái đầu của tên
            'avatar_url' => $this->resource->avatar_url,
        ];
    }
}
