<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * IdentityServiceProvider khai báo morph map `user` / `mentor`: đổi `tokenable_type` đã lưu bằng tên class đầy đủ
 * sang tên ngắn, nếu không token Sanctum đã cấp sẽ không còn tìm ra tài khoản.
 */
return new class extends Migration
{
    /** @var array<string, string> Tên class => tên ngắn */
    private const ALIASES = [
        'App\\Module\\Identity\\Domain\\Model\\User' => 'user',
        'App\\Module\\Identity\\Domain\\Model\\Mentor' => 'mentor',
    ];

    public function up(): void
    {
        foreach (self::ALIASES as $class => $alias) {
            $this->rename($class, $alias);
        }
    }

    public function down(): void
    {
        foreach (self::ALIASES as $class => $alias) {
            $this->rename($alias, $class);
        }
    }

    private function rename(string $from, string $to): void
    {
        DB::table('personal_access_tokens')
            ->where('tokenable_type', $from)
            ->update(['tokenable_type' => $to]);
    }
};
