<?php

declare(strict_types=1);

namespace App\Module\Identity\Inbound\Rest\V1\Dto;

use App\Module\Identity\Application\Output\LoginAccountOutput;
use App\Module\Identity\Application\Output\LoginMentorOutput;
use App\Module\Identity\Application\Output\LoginUserOutput;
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
        $output = $this->resource;

        return [
            'token' => $output->token,
            'token_type' => 'Bearer',
            'account' => match (true) {
                $output instanceof LoginUserOutput => new UserResource($output->user),
                $output instanceof LoginMentorOutput => new MentorResource($output->mentor),
            },
        ];
    }
}
