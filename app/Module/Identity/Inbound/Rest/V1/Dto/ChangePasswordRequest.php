<?php

declare(strict_types=1);

namespace App\Module\Identity\Inbound\Rest\V1\Dto;

use App\Module\Identity\Application\Command\ChangePasswordCommand;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use Illuminate\Foundation\Http\FormRequest;

class ChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof User || $this->user() instanceof Mentor;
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
        /** @var User|Mentor $account */
        $account = $this->user();
        $validated = $this->validated();

        return new ChangePasswordCommand(
            account: $account,
            currentPassword: $validated['current_password'],
            newPassword: $validated['password'],
        );
    }
}
