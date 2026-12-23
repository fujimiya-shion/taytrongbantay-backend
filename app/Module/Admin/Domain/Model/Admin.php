<?php

declare(strict_types=1);

namespace App\Module\Admin\Domain\Model;

use App\Shared\Storage\MediaStorageInterface;
use BezhanSalleh\FilamentShield\Support\Utils;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable('email', 'password', 'name', 'avatar')]
#[Hidden('password')]
class Admin extends Authenticatable implements FilamentUser, HasAvatar
{
    use HasRoles, SoftDeletes;

    protected string $guardName = 'admin';

    public function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Ai được vào panel:
     * - chỉ panel "admin" (FilamentAdminPanelProvider);
     * - có role super_admin, hoặc có ít nhất một role bất kỳ của guard admin
     *   (panel_user hay role tạo trong màn hình Roles).
     * Tài khoản chưa được gán role nào thì đăng nhập đúng mật khẩu vẫn bị chặn.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        if ($panel->getId() !== 'admin') {
            return false;
        }

        if ($this->hasRole(Utils::getSuperAdminName())) {
            return true;
        }

        return $this->roles->isNotEmpty();
    }

    public function getFilamentAvatarUrl(): ?string
    {
        return $this->avatar_url;
    }

    /**
     * `avatar_url`: URL công khai của ảnh đại diện, null khi chưa có ảnh.
     *
     * @return Attribute<string|null, never>
     */
    protected function avatarUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->avatar === null
            ? null
            : app(MediaStorageInterface::class)->url($this->avatar));
    }
}
