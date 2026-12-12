<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Model;

use App\Module\Identity\Domain\Enum\AccountStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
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
])]
#[Hidden(['password', 'remember_token'])]
class Mentor extends Authenticatable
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
}
