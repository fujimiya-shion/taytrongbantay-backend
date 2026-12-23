<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Model;

use App\Module\Identity\Domain\Enum\AccountStatus;
use App\Module\Identity\Domain\Enum\ParentalConsentMethod;
use App\Shared\Storage\MediaStorageInterface;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

// Model không nằm trong App\Models nên phải chỉ rõ factory, Laravel không tự đoán được.
#[UseFactory(UserFactory::class)]
#[Fillable([
    'name',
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
    'parental_consent_at',
    'parental_consent_method',
    'parental_consent_by_type',
    'parental_consent_by_id',
    'avatar',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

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
            'parental_consent_at' => 'datetime',
            'parental_consent_method' => ParentalConsentMethod::class,
        ];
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
