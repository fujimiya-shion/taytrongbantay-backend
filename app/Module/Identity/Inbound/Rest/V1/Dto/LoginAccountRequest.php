<?php

declare(strict_types=1);

namespace App\Module\Identity\Inbound\Rest\V1\Dto;

use App\Module\Identity\Application\Command\LoginAccountCommand;
use Illuminate\Foundation\Http\FormRequest;

class LoginAccountRequest extends FormRequest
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
            'password' => ['required', 'string'],
        ];
    }

    public function toCommand(): LoginAccountCommand
    {
        $validated = $this->validated();

        return new LoginAccountCommand(
            email: $validated['email'],
            password: $validated['password'],
            ip: (string) $this->ip(),
        );
    }
}
