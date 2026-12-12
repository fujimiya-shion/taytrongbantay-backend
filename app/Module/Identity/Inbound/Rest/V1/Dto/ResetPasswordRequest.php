<?php

declare(strict_types=1);

namespace App\Module\Identity\Inbound\Rest\V1\Dto;

use App\Module\Identity\Application\Command\ResetPasswordCommand;
use App\Module\Identity\Domain\Enum\AccountType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ResetPasswordRequest extends FormRequest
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
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'account_type' => ['required', Rule::enum(AccountType::class)],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function toCommand(): ResetPasswordCommand
    {
        $validated = $this->validated();

        return new ResetPasswordCommand(
            token: $validated['token'],
            email: $validated['email'],
            accountType: AccountType::from($validated['account_type']),
            password: $validated['password'],
        );
    }
}
