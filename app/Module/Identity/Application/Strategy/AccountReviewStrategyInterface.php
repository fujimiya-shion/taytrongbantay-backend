<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Strategy;

use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Event\RegistrationApproved;
use App\Module\Identity\Domain\Exception\RegistrationNotPendingException;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Duyệt / từ chối đăng ký theo từng loại tài khoản (#100), cùng cách với AccountRegistrationStrategyInterface.
 * Các method đọc/ghi gọi bên trong transaction của use case.
 */
interface AccountReviewStrategyInterface
{
    public function supports(AccountType $accountType): bool;

    /**
     * Tìm tài khoản đang chờ duyệt và khoá dòng tới hết transaction.
     *
     * @throws ModelNotFoundException không có tài khoản với id này
     * @throws RegistrationNotPendingException tài khoản không còn ở Pending
     */
    public function findPending(int $id): Authenticatable;

    /**
     * Ghi kết quả duyệt (status, reviewed_at, reviewed_by, rejection_reason) lên tài khoản ở bảng này.
     *
     * @param  array<string, mixed>  $review
     */
    public function markReviewed(Authenticatable $account, array $review): Authenticatable;

    /**
     * Bảng của loại này đã có tài khoản dùng email này chưa (đổi loại khi duyệt).
     */
    public function emailExists(string $email): bool;

    /**
     * Tạo tài khoản ở bảng này từ tài khoản loại khác khi Admin đổi loại: giữ email, hồ sơ,
     * mật khẩu, trạng thái xác thực email và ngày đăng ký; id mới.
     *
     * @param  array<string, mixed>  $review
     */
    public function createFrom(Authenticatable $source, array $review): Authenticatable;

    /**
     * Xoá tài khoản khỏi bảng này (bước đầu của đổi loại). Không xoá được thì ném lỗi để rollback,
     * tránh nhân đôi tài khoản ở 2 bảng.
     */
    public function remove(Authenticatable $account): void;

    /**
     * Event phát sau khi duyệt xong, cho tài khoản thuộc loại này.
     */
    public function approvedEvent(Authenticatable $account): RegistrationApproved;
}
