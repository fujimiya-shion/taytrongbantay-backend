<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Enum;

/**
 * Cách lấy đồng ý của phụ huynh / người giám hộ cho Thiếu niên chưa đủ tuổi (DEC-05 #16, Nghị định 13/2023).
 */
enum ParentalConsentMethod: string
{
    /** Phụ huynh ký giấy đồng ý, giấy lưu tại Hội thánh; người duyệt (Admin / ACHD) xác nhận đã có giấy khi duyệt. */
    case ChurchRecord = 'church_record';
}
