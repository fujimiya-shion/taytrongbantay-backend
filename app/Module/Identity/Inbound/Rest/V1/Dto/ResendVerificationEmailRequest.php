<?php

declare(strict_types=1);

namespace App\Module\Identity\Inbound\Rest\V1\Dto;

use App\Module\Identity\Application\Command\ResendVerificationEmailCommand;
use App\Module\Identity\Domain\Enum\AccountType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'account_type' => ['required', Rule::enum(AccountType::class)],
        ];
    }

    public function toCommand(): ResendVerificationEmailCommand
    {
        return new ResendVerificationEmailCommand(
            email: $this->validated('email'),
            accountType: AccountType::from($this->validated('account_type')),
            ip: (string) $this->ip(),
        );
    }
}
