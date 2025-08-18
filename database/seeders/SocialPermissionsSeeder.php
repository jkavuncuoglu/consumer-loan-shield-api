<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class SocialPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $guard = config('auth.defaults.guard', 'web');

        // Create permissions (idempotent)
        $permView = Permission::findOrCreate('social.view', $guard);
        $permQueue = Permission::findOrCreate('social.queue.manage', $guard);
        $permAccounts = Permission::findOrCreate('social.accounts.manage', $guard);

        // Helper to sync permissions if role exists
        $grant = function (string $roleName, array $perms) use ($guard): void {
            try {
                $role = Role::findByName($roleName, $guard);
                $role->givePermissionTo($perms);
            } catch (\Throwable $e) {
                // Role may not exist in some environments; skip gracefully.
            }
        };

        // Assign
        $grant('superadmin', [$permView, $permQueue, $permAccounts]);
        $grant('admin', [$permView, $permQueue, $permAccounts]);
        $grant('editor', [$permView, $permQueue]);
    }
}
