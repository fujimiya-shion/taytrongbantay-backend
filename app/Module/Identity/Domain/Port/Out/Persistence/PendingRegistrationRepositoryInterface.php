<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Port\Out\Persistence;

use App\Core\Repository\ReadRepositoryInterface;

/**
 * Đọc danh sách đăng ký đang chờ duyệt (Thiếu niên + ACHD) cho màn Admin (#101). Chỉ đọc: duyệt / từ chối
 * ghi qua `UserRepositoryInterface` / `MentorRepositoryInterface` trong use case của #100.
 *
 * Cột lọc / sắp xếp được: `account_type`, `church_id`, `church_other`, `created_at`, `full_name`, `email`,
 * `search_text` (họ tên + email, để tìm một ô cho cả hai cột).
 */
interface PendingRegistrationRepositoryInterface extends ReadRepositoryInterface {}
