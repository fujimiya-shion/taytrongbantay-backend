<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('churches', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('level', 20)->index();
            // Chi hội cha. Hội thánh chỉ ẩn, không xoá, nên không cho xoá chi hội còn hội thánh trực thuộc.
            $table->foreignId('parent_id')->nullable()->index()->constrained('churches')->restrictOnDelete();
            $table->string('province', 100)->index();
            $table->string('ward', 100)->nullable();
            // Mã trong file nguồn, dùng để đối chiếu khi import lại. Null = Admin tự thêm.
            $table->string('source_ref', 100)->nullable()->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('churches');
    }
};
