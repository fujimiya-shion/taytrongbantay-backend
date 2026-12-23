<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Exception;

use App\Core\Exception\BusinessException;

/**
 * Duyệt Thiếu niên chưa đủ tuổi mà người duyệt chưa xác nhận có đồng ý của phụ huynh (#41 quy tắc 3, DEC-05 #16).
 */
final class ParentalConsentRequiredException extends BusinessException
{
    public function __construct(int $adultAge)
    {
        parent::__construct(
            message: __('identity::registration_review.errors.parental_consent_required', ['age' => $adultAge]),
            errors: ['parental_consent' => [__('identity::registration_review.errors.parental_consent_field_required')]],
        );
    }
}
