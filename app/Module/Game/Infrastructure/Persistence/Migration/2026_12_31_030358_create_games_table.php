<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('games', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->string('input_type', 20);
            // [{type, min_answers, max_answers}]; số đáp án null = không giới hạn (câu ghép từ).
            $table->jsonb('supported_question_types');
            // {time_per_question, lives, shuffle_questions, shuffle_answers, sound}
            $table->jsonb('default_config');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('games');
    }
};
