<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kết quả duyệt đăng ký (#100): thời điểm và Admin duyệt/từ chối, lý do từ chối.
 */
return new class extends Migration
{
    /** @var list<string> */
    private array $tables = ['users', 'mentors'];

    public function up(): void
    {
        foreach ($this->tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->timestamp('reviewed_at')->nullable();
                // Admin (bảng admins) đã duyệt / từ chối; xoá Admin thì để trống.
                $table->foreignId('reviewed_by')->nullable()->index()->constrained('admins')->nullOnDelete();
                $table->text('rejection_reason')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropConstrainedForeignId('reviewed_by');
                $table->dropColumn(['reviewed_at', 'rejection_reason']);
            });
        }
    }
};
