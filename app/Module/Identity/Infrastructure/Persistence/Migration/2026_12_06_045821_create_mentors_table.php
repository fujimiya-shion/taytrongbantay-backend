<?php

declare(strict_types=1);

use App\Module\Identity\Domain\Enum\AccountStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mentors', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 100);
            $table->string('email')->unique();
            $table->unsignedBigInteger('church_id')->nullable()->index();
            $table->string('church_other')->nullable();
            $table->date('birth_date');
            $table->string('status', 20)->default(AccountStatus::Pending->value)->index();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mentors');
    }
};
