<?php

declare(strict_types=1);

namespace App\Module\Identity\Inbound\Rest\V1\Dto;

use App\Module\Identity\Application\Command\ResendVerificationEmailCommand;
use Illuminate\Foundation\Http\FormRequest;

class ResendVerificationEmailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
        ];
    }

    public function toCommand(): ResendVerificationEmailCommand
    {
        return new ResendVerificationEmailCommand(
            email: $this->validated('email'),
            ip: (string) $this->ip(),
        );
    }
}
