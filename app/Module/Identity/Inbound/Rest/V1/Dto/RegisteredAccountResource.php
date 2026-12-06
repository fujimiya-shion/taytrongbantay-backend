<?php

declare(strict_types=1);

namespace App\Module\Identity\Inbound\Rest\V1\Dto;

use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read User|Mentor $resource
 */
class RegisteredAccountResource extends JsonResource
{
    public function __construct(
        User|Mentor $resource,
        private readonly AccountType $accountType,
    ) {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'full_name' => $this->resource->full_name,
            'email' => $this->resource->email,
            'account_type' => $this->accountType->value,
            'church_id' => $this->resource->church_id,
            'church_other' => $this->resource->church_other,
            'birth_date' => $this->resource->birth_date?->format('d/m/Y'),
            'status' => $this->resource->status->value,
        ];
    }
}
