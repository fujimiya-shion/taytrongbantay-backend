<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Exception;

use App\Core\Exception\BusinessException;

/**
 * Từ chối đăng ký bắt buộc có lý do (#35 quy tắc 3).
 */
final class RejectionReasonRequiredException extends BusinessException
{
    public function __construct()
    {
        parent::__construct(
            message: __('identity::registration_review.errors.reason_required'),
            errors: ['reason' => [__('identity::registration_review.errors.reason_field_required')]],
        );
    }
}
