<?php

declare(strict_types=1);

namespace App\Module\Identity\Inbound\Rest\V1\Dto;

use App\Module\Identity\Application\Command\ForgotPasswordCommand;
use App\Module\Identity\Domain\Enum\AccountType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ForgotPasswordRequest extends FormRequest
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
            // Không có rule `exists`: kiểm tra tồn tại sẽ lộ email nào đã đăng ký.
            'email' => ['required', 'string', 'email', 'max:255'],
            'account_type' => ['required', Rule::enum(AccountType::class)],
        ];
    }

    public function toCommand(): ForgotPasswordCommand
    {
        $validated = $this->validated();

        return new ForgotPasswordCommand(
            email: $validated['email'],
            accountType: AccountType::from($validated['account_type']),
        );
    }
}
