<?php

namespace Database\Seeders;

use App\Module\Admin\Infrastructure\Seeder\AdminDatabaseSeeder;
use App\Module\Game\Infrastructure\Seeder\GameDatabaseSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            AdminDatabaseSeeder::class,
            GameDatabaseSeeder::class,
        ]);
    }
}
