<?php

declare(strict_types=1);

namespace App\Shared\Policy;

use Closure;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Traits\HasRoles;

/**
 * Base Policy cho tài nguyên có chủ sở hữu polymorphic (vd QuestionSet, Room thuộc Mentor hoặc Admin).
 * Bảng tài nguyên có cột `owner_type` / `owner_id` (`$table->morphs('owner')`), model khai báo `owner(): MorphTo`.
 *
 * Không biết trước có những loại tài khoản nào; quyết định theo hai nhóm:
 *  - Tài khoản phân quyền bằng role (model dùng trait `HasRoles` của Spatie, vd Admin): theo permission Shield
 *    `<Ability>:<Subject>` (vd `Update:QuestionSet`), không xét chủ sở hữu. Role nào có quyền gì do super_admin
 *    cấu hình trong màn Roles. Loại tài khoản mới dùng role thì tự đi nhánh này, không sửa lớp này.
 *  - Tài khoản quyền cố định (vd Mentor, BRD mục 2): lớp con khai báo trong `ownerAccounts()`. Được xem danh sách
 *    và tạo; xem / sửa / xoá chỉ tài nguyên của mình.
 *  - Còn lại (vd Thiếu niên, hoặc loại chưa được khai báo): không có quyền nào.
 *
 * Lớp con (trong module của tài nguyên): cài `subject()`, `ownerAccounts()`, override ability có luật riêng
 * (vd `view` cho phép xem bộ câu hỏi Public), rồi đăng ký `Gate::policy()`.
 */
abstract class OwnedResourcePolicy
{
    /** Subject trong tên permission Shield, vd `QuestionSet` → `Update:QuestionSet`. */
    abstract protected function subject(): string;

    /**
     * Class model của các loại tài khoản có quyền cố định trên tài nguyên này, vd `[Mentor::class]`.
     *
     * @return list<class-string<Model>>
     */
    abstract protected function ownerAccounts(): array;

    public function viewAny(Authenticatable $account): bool
    {
        return $this->decide($account, 'ViewAny', fn (): bool => true);
    }

    public function view(Authenticatable $account, Model $resource): bool
    {
        return $this->decide($account, 'View', fn (Model $owner): bool => $this->isOwnedBy($resource, $owner));
    }

    public function create(Authenticatable $account): bool
    {
        return $this->decide($account, 'Create', fn (): bool => true);
    }

    public function update(Authenticatable $account, Model $resource): bool
    {
        return $this->decide($account, 'Update', fn (Model $owner): bool => $this->isOwnedBy($resource, $owner));
    }

    public function delete(Authenticatable $account, Model $resource): bool
    {
        return $this->decide($account, 'Delete', fn (Model $owner): bool => $this->isOwnedBy($resource, $owner));
    }

    /** So `owner_type` / `owner_id` của tài nguyên với tài khoản, không cần load quan hệ `owner`. */
    public function isOwnedBy(Model $resource, Model $account): bool
    {
        return $resource->getAttribute('owner_type') === $account->getMorphClass()
            && (string) $resource->getAttribute('owner_id') === (string) $account->getKey();
    }

    /**
     * @param  Closure(Model): bool  $ownerRule  Luật cho tài khoản quyền cố định
     */
    protected function decide(Authenticatable $account, string $ability, Closure $ownerRule): bool
    {
        if (! $account instanceof Model) {
            return false;
        }

        if ($this->usesRoles($account)) {
            return $account instanceof Authorizable && $account->can("{$ability}:{$this->subject()}");
        }

        foreach ($this->ownerAccounts() as $class) {
            if ($account instanceof $class) {
                return $ownerRule($account);
            }
        }

        return false;
    }

    private function usesRoles(Model $account): bool
    {
        return in_array(HasRoles::class, class_uses_recursive($account), true);
    }
}
