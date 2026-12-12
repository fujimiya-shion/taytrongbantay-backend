<?php

declare(strict_types=1);

namespace App\Module\Identity\Inbound\Rest\V1\Dto;

use App\Module\Identity\Application\Command\VerifyEmailCommand;
use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Exception\InvalidVerificationLinkException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\URL;

/**
 * Link trong email: /api/v1/auth/email/verify/{type}/{id}/{hash}?expires=...&signature=...
 */
class VerifyEmailRequest extends FormRequest
{
    // Chữ ký sai (link bị sửa) thì dừng ngay. Hết hạn thì để use case quyết định
    // (tài khoản đã xác thực rồi thì vẫn báo thành công).
    public function authorize(): bool
    {
        return URL::hasCorrectSignature($this);
    }

    protected function failedAuthorization(): never
    {
        throw new InvalidVerificationLinkException;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    public function toCommand(): VerifyEmailCommand
    {
        return new VerifyEmailCommand(
            accountType: AccountType::from((string) $this->route('type')),
            accountId: (int) $this->route('id'),
            hash: (string) $this->route('hash'),
            linkExpired: ! URL::signatureHasNotExpired($this),
        );
    }
}
