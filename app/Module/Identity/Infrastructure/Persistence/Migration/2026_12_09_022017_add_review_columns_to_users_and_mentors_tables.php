<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kết quả duyệt đăng ký (#100): thời điểm Admin duyệt/từ chối và lý do từ chối.
 */
return new class extends Migration
{
    /** @var list<string> */
    private array $tables = ['users', 'mentors'];

    public function up(): void
    {
        foreach ($this->tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->timestamp('reviewed_at')->nullable()->after('status');
                $table->text('rejection_reason')->nullable()->after('reviewed_at');
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn(['reviewed_at', 'rejection_reason']);
            });
        }
    }
};
