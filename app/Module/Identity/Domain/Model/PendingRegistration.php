<?php

declare(strict_types=1);

namespace App\Module\Identity\Domain\Model;

use App\Module\Identity\Domain\Enum\AccountType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Read model chỉ đọc cho màn "Đăng ký chờ duyệt" (#101): một dòng là một tài khoản Pending của `users`
 * (Thiếu niên) hoặc `mentors` (ACHD). Không có bảng riêng: `PendingRegistrationRepository` dựng nguồn dữ liệu
 * bằng `UNION ALL` hai bảng, đặt tên `pending_registrations`.
 *
 * Khoá `key` = "<account_type>-<id>" vì id chỉ duy nhất trong từng bảng. Ghi (duyệt / từ chối) luôn đi qua
 * use case của #100 với `account_type` + `account_id`, không ghi qua model này.
 *
 * @property string $key
 * @property AccountType $account_type
 * @property int $account_id
 * @property string|null $full_name
 * @property string $email
 * @property int|null $church_id
 * @property string|null $church_other
 * @property Carbon|null $birth_date
 * @property Carbon|null $email_verified_at
 * @property Carbon|null $created_at
 */
final class PendingRegistration extends Model
{
    protected $table = 'pending_registrations';

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'account_type' => AccountType::class,
            'account_id' => 'integer',
            'church_id' => 'integer',
            'birth_date' => 'date',
            'email_verified_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }
}
