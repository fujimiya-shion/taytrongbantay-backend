<?php

declare(strict_types=1);

namespace App\Module\Identity\Inbound\Rest\V1\Dto;

use App\Module\Identity\Application\Command\ChangePasswordCommand;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Foundation\Http\FormRequest;

class ChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof Authenticatable;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function toCommand(): ChangePasswordCommand
    {
        /** @var Authenticatable $account */
        $account = $this->user();
        $validated = $this->validated();

        return new ChangePasswordCommand(
            account: $account,
            currentPassword: $validated['current_password'],
            newPassword: $validated['password'],
        );
    }
}
