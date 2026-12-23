<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bằng chứng đồng ý của phụ huynh cho Thiếu niên chưa đủ tuổi (#41, #110): thời điểm, cách xác nhận, ai xác nhận.
 * Người xác nhận lưu dạng morph (alias `admin`, sau này `mentor` khi ACHD được duyệt #206).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('parental_consent_at')->nullable()->after('rejection_reason');
            $table->string('parental_consent_method', 30)->nullable()->after('parental_consent_at');
            $table->string('parental_consent_by_type', 30)->nullable()->after('parental_consent_method');
            $table->unsignedBigInteger('parental_consent_by_id')->nullable()->after('parental_consent_by_type');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'parental_consent_at',
                'parental_consent_method',
                'parental_consent_by_type',
                'parental_consent_by_id',
            ]);
        });
    }
};
