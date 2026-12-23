<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Model;

use App\Module\Identity\Domain\Enum\AccountStatus;
use App\Shared\Storage\MediaStorageInterface;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable([
    'full_name',
    'email',
    'password',
    'church_id',
    'church_other',
    'birth_date',
    'status',
    'email_verified_at',
    'reviewed_at',
    'reviewed_by',
    'rejection_reason',
    'avatar',
])]
#[Hidden(['password', 'remember_token'])]
class Mentor extends Authenticatable implements FilamentUser, HasAvatar, HasName
{
    use HasApiTokens, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status' => AccountStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * Chỉ panel "mentor" (FilamentMentorPanelProvider) và chỉ ACHD đang Active.
     * Pending / Rejected / Locked nhập đúng mật khẩu vẫn bị từ chối (Filament báo như sai mật khẩu).
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'mentor' && $this->status === AccountStatus::Active;
    }

    public function getFilamentName(): string
    {
        return $this->full_name;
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
