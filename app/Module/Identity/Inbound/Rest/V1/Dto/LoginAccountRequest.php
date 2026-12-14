<?php

declare(strict_types=1);

namespace App\Module\Identity\Inbound\Rest\V1\Dto;

use App\Module\Identity\Application\Command\LoginAccountCommand;
use App\Module\Identity\Domain\Enum\AccountType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'account_type' => ['required', Rule::enum(AccountType::class)],
        ];
    }

    public function toCommand(): LoginAccountCommand
    {
        $validated = $this->validated();

        return new LoginAccountCommand(
            email: $validated['email'],
            password: $validated['password'],
            accountType: AccountType::from($validated['account_type']),
            ip: (string) $this->ip(),
        );
    }
}
