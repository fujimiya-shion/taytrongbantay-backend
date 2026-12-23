<?php

declare(strict_types=1);

namespace App\Module\Identity\Inbound\Rest\V1\Dto;

use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Model\Mentor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read Mentor $resource
 */
class MentorResource extends JsonResource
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
            'account_type' => AccountType::Mentor->value,
            'church_id' => $this->resource->church_id,
            'church_other' => $this->resource->church_other,
            'birth_date' => $this->resource->birth_date?->format('d/m/Y'),
            'status' => $this->resource->status->value,
            // null: FE hiện ảnh mặc định theo chữ cái đầu của tên
            'avatar_url' => $this->resource->avatar_url,
        ];
    }
}
