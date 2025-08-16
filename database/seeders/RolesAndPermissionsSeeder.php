<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Create permissions
        $permissions = [
            'access-admin',
            'manage-users',
            'manage-content',
            'view-reports',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }

        // Create roles and assign existing permissions
        $superadmin = Role::firstOrCreate(['name' => 'superadmin']);
        $admin = Role::firstOrCreate(['name' => 'admin']);
        $subscriber = Role::firstOrCreate(['name' => 'subscriber']);
        $guest = Role::firstOrCreate(['name' => 'guest']);

        // Superadmin gets all permissions
        $superadmin->givePermissionTo(Permission::all());

        // Admin gets a defined subset (all current listed permissions)
        $admin->givePermissionTo($permissions);
        $subscriber->givePermissionTo(['view-reports']);
        // guest has no special permissions by default
    }
}
