<?php

declare(strict_types=1);

namespace App\Module\Admin\Domain\Port\Out\Persistence;

use App\Core\Repository\ReadRepositoryInterface;
use App\Core\Repository\WriteRepositoryInterface;
use App\Module\Admin\Domain\Model\Admin;

/**
 * Method đọc/ghi chung lấy từ Read/WriteRepositoryInterface;
 * ở đây chỉ khai báo method riêng của module Admin.
 */
interface AdminRepositoryInterface extends ReadRepositoryInterface, WriteRepositoryInterface
{
    public function findByEmail(string $email): ?Admin;

    /**
     * Tạo mới nếu chưa có admin với email này, có rồi thì cập nhật.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function upsertByEmail(string $email, array $attributes): Admin;

    /**
     * Thay toàn bộ role (guard admin) của tài khoản.
     *
     * @param  list<string>  $roles  Tên role
     */
    public function syncRoles(Admin $admin, array $roles): void;

    /**
     * Permission (guard admin) của từng role.
     *
     * @param  list<string>  $roles  Tên role
     * @return array<string, list<string>> Tên role => tên permission
     */
    public function permissionNamesByRole(array $roles): array;

    /**
     * Mọi permission của tài khoản (qua role và gán trực tiếp).
     *
     * @return list<string>
     */
    public function permissionNamesOf(Admin $admin): array;
}
