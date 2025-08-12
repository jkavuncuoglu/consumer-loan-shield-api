<?php

namespace Database\Seeders;

use App\Domains\Users\Database\seeders\UserSeeder;
use Illuminate\Database\Seeder;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(
            UserSeeder::class
        );
    }
}
