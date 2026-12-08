<?php

declare(strict_types=1);

namespace App\Module\Identity\Inbound\Rest\V1\Dto;

use App\Module\Identity\Application\Output\LoginAccountOutput;
use App\Module\Identity\Domain\Model\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read LoginAccountOutput $resource
 */
class AuthTokenResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $account = $this->resource->account;

        return [
            'token' => $this->resource->token,
            'token_type' => 'Bearer',
            'account' => $account instanceof User ? new UserResource($account) : new MentorResource($account),
        ];
    }
}
