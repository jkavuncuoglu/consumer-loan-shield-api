<?php

namespace Database\Seeders;

use App\Domain\Users\Models\User;
use App\Domain\Users\Enums\Gender;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create a superadmin user
        $superadmin = User::firstOrCreate(
            ['email' => 'admin@loanshield.com'],
            [
                'first_name' => 'Super',
                'last_name' => 'Admin',
                'username' => 'superadmin',
                'phone' => '+12025550100',
                'gender' => Gender::PreferNotToSay,
                'password' => Hash::make('admin123'),
                'email_verified_at' => now(),
                'accepts_marketing' => false,
            ]
        );

        $superadmin->assignRole('superadmin');

        $this->command->info('Superadmin user created: admin@loanshield.com / admin123');

        // Create a regular admin user
        $admin = User::firstOrCreate(
            ['email' => 'moderator@loanshield.com'],
            [
                'first_name' => 'Site',
                'last_name' => 'Admin',
                'username' => 'siteadmin',
                'phone' => '+12025550101',
                'gender' => Gender::PreferNotToSay,
                'password' => Hash::make('admin123'),
                'email_verified_at' => now(),
                'accepts_marketing' => false,
            ]
        );

        $admin->assignRole('admin');

        $this->command->info('Admin user created: moderator@loanshield.com / admin123');

        // Create an editor user
        $editor = User::firstOrCreate(
            ['email' => 'editor@loanshield.com'],
            [
                'first_name' => 'Content',
                'last_name' => 'Editor',
                'username' => 'editor',
                'phone' => '+12025550102',
                'gender' => Gender::PreferNotToSay,
                'password' => Hash::make('editor123'),
                'email_verified_at' => now(),
                'accepts_marketing' => false,
            ]
        );

        $editor->assignRole('editor');

        $this->command->info('Editor user created: editor@loanshield.com / editor123');
    }
}