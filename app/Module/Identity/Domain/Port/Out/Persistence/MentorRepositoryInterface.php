<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Port\Out\Persistence;

use App\Core\Repository\ReadRepositoryInterface;
use App\Core\Repository\WriteRepositoryInterface;
use App\Module\Identity\Domain\Model\Mentor;
use Carbon\CarbonInterface;

interface MentorRepositoryInterface extends ReadRepositoryInterface, WriteRepositoryInterface
{
    public function findByEmail(string $email): ?Mentor;

    /**
     * Tìm theo id và khoá dòng (SELECT ... FOR UPDATE) tới hết transaction hiện tại (#100):
     * hai Admin duyệt cùng lúc thì người sau phải chờ, rồi thấy trạng thái mới.
     */
    public function findForUpdate(int $id): ?Mentor;

    /**
     * Tạo tài khoản ACHD từ tài khoản Thiếu niên được Admin đổi loại khi duyệt (#100),
     * giữ nguyên ngày đăng ký (created_at) của tài khoản cũ.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function createTransferred(array $attributes, CarbonInterface $registeredAt): Mentor;

    public function revokeTokens(int|string $id): void;
}
