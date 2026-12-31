<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tên Hội thánh viết thường, bỏ dấu để tìm "tan dinh" vẫn ra "Tân Định" (US-03.03 #44).
 * Là cột generated nên PostgreSQL tự cập nhật cả khi import bằng upsert (không qua event của model).
 */
return new class extends Migration
{
    private const array UNACCENTED = [
        'a' => 'àáảãạăằắẳẵặâầấẩẫậ',
        'e' => 'èéẻẽẹêềếểễệ',
        'i' => 'ìíỉĩị',
        'o' => 'òóỏõọôồốổỗộơờớởỡợ',
        'u' => 'ùúủũụưừứửữự',
        'y' => 'ỳýỷỹỵ',
        'd' => 'đ',
    ];

    public function up(): void
    {
        // Tìm `%từ khoá%` cần index trigram; index B-tree chỉ dùng được cho tiền tố.
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');

        Schema::table('churches', function (Blueprint $table) {
            $table->text('search_name')->storedAs($this->searchNameExpression());
        });

        DB::statement('CREATE INDEX churches_search_name_trgm_index ON churches USING gin (search_name gin_trgm_ops)');
    }

    public function down(): void
    {
        Schema::table('churches', function (Blueprint $table) {
            $table->dropColumn('search_name');
        });
    }

    private function searchNameExpression(): string
    {
        $from = '';
        $to = '';

        foreach (self::UNACCENTED as $plain => $accented) {
            $from .= $accented.mb_strtoupper($accented);
            $to .= str_repeat($plain, 2 * mb_strlen($accented));
        }

        return "lower(translate(normalize(name, NFC), '{$from}', '{$to}'))";
    }
};
