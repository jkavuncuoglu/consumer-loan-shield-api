<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BlogUriSettingSeeder extends Seeder
{
    /**
     * Run the database seeder.
     */
    public function run(): void
    {
        // Add blog URI setting if it doesn't exist
        DB::table('settings')->updateOrInsert(
            ['key' => 'blog_uri'],
            [
                'key' => 'blog_uri',
                'value' => json_encode('blog'),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }
}
