<?php

declare(strict_types=1);

namespace App\Module\Identity\Inbound\Rest\V1\Dto;

use App\Module\Identity\Application\Command\RegisterAccountCommand;
use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterAccountRequest extends FormRequest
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
            'full_name' => ['required', 'string', 'min:2', 'max:100'],
            // Email chỉ unique trong từng loại tài khoản: một email được có cả tài khoản Thiếu niên lẫn ACHD.
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique($this->accountModel(), 'email')],
            'account_type' => ['required', Rule::enum(AccountType::class)],
            'church_id' => ['nullable', 'integer', 'required_without:church_other'],
            'church_other' => ['nullable', 'string', 'max:255', 'required_without:church_id'],
            'birth_date' => ['required', 'date_format:d/m/Y', 'before_or_equal:today'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'Email is already in use',
        ];
    }

    /**
     * Model của loại tài khoản đang đăng ký, để check unique email đúng bảng.
     * account_type sai thì rule enum đã báo lỗi, ở đây chỉ cần trả một giá trị hợp lệ.
     *
     * @return class-string<User|Mentor>
     */
    private function accountModel(): string
    {
        return AccountType::tryFrom((string) $this->input('account_type')) === AccountType::Mentor
            ? Mentor::class
            : User::class;
    }

    public function toCommand(): RegisterAccountCommand
    {
        $validated = $this->validated();

        return new RegisterAccountCommand(
            fullName: $validated['full_name'],
            email: $validated['email'],
            accountType: AccountType::from($validated['account_type']),
            churchId: isset($validated['church_id']) ? (int) $validated['church_id'] : null,
            churchOther: $validated['church_other'] ?? null,
            birthDate: Carbon::createFromFormat('d/m/Y', $validated['birth_date'])->format('Y-m-d'),
            password: $validated['password'],
        );
    }
}
