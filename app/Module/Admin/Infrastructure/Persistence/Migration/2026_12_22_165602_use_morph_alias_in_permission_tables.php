<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * AdminServiceProvider khai báo morph map `admin`: đổi `model_type` đã lưu bằng tên class đầy đủ sang tên ngắn,
 * nếu không tài khoản quản trị cũ sẽ mất role / permission.
 */
return new class extends Migration
{
    private const CLASS_NAME = 'App\\Module\\Admin\\Domain\\Model\\Admin';

    private const ALIAS = 'admin';

    public function up(): void
    {
        $this->rename(self::CLASS_NAME, self::ALIAS);
    }

    public function down(): void
    {
        $this->rename(self::ALIAS, self::CLASS_NAME);
    }

    private function rename(string $from, string $to): void
    {
        foreach (['model_has_roles', 'model_has_permissions'] as $table) {
            DB::table(config("permission.table_names.{$table}", $table))
                ->where('model_type', $from)
                ->update(['model_type' => $to]);
        }
    }
};
