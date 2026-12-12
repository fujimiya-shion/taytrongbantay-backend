<?php

declare(strict_types=1);

namespace App\Module\Identity\Inbound\Rest\V1\Dto;

use App\Module\Identity\Application\Command\UpdateProfileCommand;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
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
            'full_name' => ['required', 'string', 'min:2', 'max:100'],
            'church_id' => ['nullable', 'integer', 'required_without:church_other'],
            'church_other' => ['nullable', 'string', 'max:255', 'required_without:church_id'],
            'birth_date' => ['required', 'date_format:d/m/Y', 'before_or_equal:today'],
        ];
    }

    public function toCommand(): UpdateProfileCommand
    {
        /** @var User|Mentor $account */
        $account = $this->user();
        $validated = $this->validated();

        return new UpdateProfileCommand(
            account: $account,
            fullName: $validated['full_name'],
            churchId: isset($validated['church_id']) ? (int) $validated['church_id'] : null,
            churchOther: $validated['church_other'] ?? null,
            birthDate: Carbon::createFromFormat('d/m/Y', $validated['birth_date'])->format('Y-m-d'),
        );
    }
}
