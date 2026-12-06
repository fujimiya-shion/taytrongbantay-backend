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
        Schema::table('users', function (Blueprint $table) {
            $table->string('name')->nullable()->change();
            $table->string('full_name', 100)->nullable()->after('name');
            $table->unsignedBigInteger('church_id')->nullable()->index()->after('email');
            $table->string('church_other')->nullable()->after('church_id');
            $table->date('birth_date')->nullable()->after('church_other');
            $table->string('status', 20)->default(AccountStatus::Pending->value)->index()->after('birth_date');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'full_name',
                'church_id',
                'church_other',
                'birth_date',
                'status',
            ]);
            $table->string('name')->nullable(false)->change();
        });
    }
};
