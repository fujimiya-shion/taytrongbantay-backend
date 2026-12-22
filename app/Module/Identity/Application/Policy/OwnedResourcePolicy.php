<?php

declare(strict_types=1);

namespace App\Module\Identity\Application\Policy;

use App\Module\Admin\Domain\Model\Admin;
use App\Module\Identity\Domain\Model\Mentor;
use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * Base Policy cho tài nguyên có chủ sở hữu polymorphic (Mentor hoặc Admin), vd QuestionSet, Room.
 * Bảng tài nguyên có cột `owner_type` / `owner_id` (`$table->morphs('owner')`), model khai báo
 * `owner(): MorphTo`. Lớp con chỉ cần cài `subject()` và override ability có luật riêng
 * (vd `view` cho phép ACHD khác xem bộ câu hỏi Public), rồi đăng ký `Gate::policy()` trong module của tài nguyên.
 *
 * Ma trận (BRD mục 2):
 *  - Admin (guard admin): theo permission Shield `<Ability>:<Subject>` (vd `Update:QuestionSet`), không xét chủ sở hữu,
 *    nên role có permission (vd super_admin) xem và sửa được cả tài nguyên Private của người khác;
 *    role nào có quyền gì do super_admin cấu hình trong màn Roles.
 *  - Mentor (ACHD): quyền cố định, không role: xem danh sách và tạo; xem / sửa / xoá chỉ tài nguyên của mình.
 *  - Tài khoản khác (Thiếu niên...): không có quyền nào.
 */
abstract class OwnedResourcePolicy
{
    /** Subject trong tên permission Shield, vd `QuestionSet` → `Update:QuestionSet`. */
    abstract protected function subject(): string;

    public function viewAny(Authenticatable $account): bool
    {
        return $this->decide($account, 'ViewAny', fn (): bool => true);
    }

    public function view(Authenticatable $account, Model $resource): bool
    {
        return $this->decide($account, 'View', fn (Mentor $mentor): bool => $this->isOwnedBy($resource, $mentor));
    }

    public function create(Authenticatable $account): bool
    {
        return $this->decide($account, 'Create', fn (): bool => true);
    }

    public function update(Authenticatable $account, Model $resource): bool
    {
        return $this->decide($account, 'Update', fn (Mentor $mentor): bool => $this->isOwnedBy($resource, $mentor));
    }

    public function delete(Authenticatable $account, Model $resource): bool
    {
        return $this->decide($account, 'Delete', fn (Mentor $mentor): bool => $this->isOwnedBy($resource, $mentor));
    }

    /** So `owner_type` / `owner_id` của tài nguyên với tài khoản, không cần load quan hệ `owner`. */
    public function isOwnedBy(Model $resource, Model $account): bool
    {
        return $resource->getAttribute('owner_type') === $account->getMorphClass()
            && (string) $resource->getAttribute('owner_id') === (string) $account->getKey();
    }

    /**
     * @param  Closure(Mentor): bool  $mentorRule
     */
    protected function decide(Authenticatable $account, string $ability, Closure $mentorRule): bool
    {
        return match (true) {
            $account instanceof Admin => $account->checkPermissionTo("{$ability}:{$this->subject()}"),
            $account instanceof Mentor => $mentorRule($account),
            default => false,
        };
    }
}
