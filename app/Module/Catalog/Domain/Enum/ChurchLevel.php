<?php

declare(strict_types=1);

namespace App\Module\Catalog\Domain\Enum;

enum ChurchLevel: string
{
    case ChiHoi = 'chi_hoi';
    case HoiNhanh = 'hoi_nhanh';
    case DiemNhom = 'diem_nhom';
}
