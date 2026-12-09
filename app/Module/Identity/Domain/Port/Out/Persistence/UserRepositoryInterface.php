<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Port\Out\Persistence;

use App\Core\Repository\ReadRepositoryInterface;
use App\Core\Repository\WriteRepositoryInterface;
use App\Module\Identity\Domain\Model\User;
use Carbon\CarbonInterface;

interface UserRepositoryInterface extends ReadRepositoryInterface, WriteRepositoryInterface
{
    public function findByEmail(string $email): ?User;

    /**
     * Tạo tài khoản Thiếu niên từ tài khoản ACHD được Admin đổi loại khi duyệt (#100),
     * giữ nguyên ngày đăng ký (created_at) của tài khoản cũ.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function createTransferred(array $attributes, CarbonInterface $registeredAt): User;
}
