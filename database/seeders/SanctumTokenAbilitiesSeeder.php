<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class SanctumTokenAbilitiesSeeder extends Seeder
{
    public function run(): void
    {
        // Default abilities for Sanctum personal access tokens
        $abilities = [
            'cars:read', 'cars:write',
            'loans:read', 'loans:write',
            'car-values:read', 'car-values:write',
            'service-recalls:read', 'service-recalls:write',

            'content:view', 'content:create', 'content:edit', 'content:delete', 'content:publish',
            'editorial:approve', 'editorial:schedule', 'editorial:manage',

            'media:view', 'media:upload', 'media:edit', 'media:delete', 'media:manage',

            'social:view', 'social:publish', 'social:schedule', 'social:manage-accounts', 'social:delete',

            // Token admin ability (optional, reserved for future use)
            'tokens:manage',
        ];

        foreach ($abilities as $name) {
            Permission::findOrCreate($name, 'sanctum');
        }
    }
}
