<?php

declare(strict_types=1);

namespace App\Module\Identity\Inbound\Rest\V1\Dto;

use App\Module\Identity\Application\Command\ForgotPasswordCommand;
use Illuminate\Foundation\Http\FormRequest;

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
        ];
    }

    public function toCommand(): ForgotPasswordCommand
    {
        return new ForgotPasswordCommand(...$this->validated());
    }
}
