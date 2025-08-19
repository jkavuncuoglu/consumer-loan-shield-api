<?php

namespace Database\Seeders;

use App\Domains\Users\Database\seeders\UserSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            CategoriesSeeder::class,
            TagsSeeder::class,
        ]);
    }
}
