<?php

namespace App\Domains\Users\Database\seeders;

use App\Domains\Users\Enums\Gender;
use App\Domains\Users\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Create a known test user
        $user = User::factory()->create([
            'first_name' => 'test',
            'last_name' => 'user',
            'username' => 'test.user',
            'email' => 'testuser@example.com',
            'phone' => '+12025550123',
            'gender' => Gender::PreferNotToSay,
            'accepts_marketing' => true,
            'password' => 'password', // will be hashed by model cast
            'email_verified_at' => now(),
        ]);

        $user->attachRole('subscriber');

        // And some additional random users
        User::factory()->count(10)->create();
    }
}
