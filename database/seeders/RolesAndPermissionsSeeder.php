<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Define a comprehensive set of permissions covering common scenarios
        $permissions = [
            // Access & Dashboard
            'access-admin',
            'view-dashboard',

            // User & Role management
            'manage-users',
            'manage-roles',
            'manage-permissions',

            // Generic content management (kept for backward compatibility)
            'manage-content',

            // Blog / Articles
            'blog-view',
            'blog-create',
            'blog-edit',
            'blog-delete',
            'blog-publish',

            // Comments
            'comment-view',
            'comment-create',
            'comment-edit',
            'comment-delete',
            'comment-moderate',

            // Pages
            'page-view',
            'page-create',
            'page-edit',
            'page-delete',

            // Media/Library
            'media-upload',
            'media-manage',

            // Analytics & Reports
            'view-reports',
            'view-analytics',

            // Subscription & Billing
            'subscription-view',
            'subscription-manage',
            'billing-view',
            'billing-manage',

            // Support / Tickets
            'ticket-view',
            'ticket-create',
            'ticket-manage',

            // Settings & System
            'settings-manage',
            'system-manage',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }

        // Create roles (idempotent)
        $superadmin = Role::firstOrCreate(['name' => 'superadmin']);
        $admin = Role::firstOrCreate(['name' => 'admin']);
        $editor = Role::firstOrCreate(['name' => 'editor']);
        $author = Role::firstOrCreate(['name' => 'author']);
        $contributor = Role::firstOrCreate(['name' => 'contributor']);
        $moderator = Role::firstOrCreate(['name' => 'moderator']);
        $support = Role::firstOrCreate(['name' => 'support']);
        $analyst = Role::firstOrCreate(['name' => 'analyst']);
        $accountant = Role::firstOrCreate(['name' => 'accountant']);
        $subscriber = Role::firstOrCreate(['name' => 'subscriber']);
        $blogReader = Role::firstOrCreate(['name' => 'blog-reader']);
        $guest = Role::firstOrCreate(['name' => 'guest']);

        // Assign permissions per role
        $superadmin->syncPermissions(Permission::all());

        $admin->syncPermissions([
            'access-admin', 'view-dashboard',
            'manage-users', 'manage-roles', 'manage-permissions',
            'manage-content',
            'blog-view', 'blog-create', 'blog-edit', 'blog-delete', 'blog-publish',
            'comment-view', 'comment-create', 'comment-edit', 'comment-delete', 'comment-moderate',
            'page-view', 'page-create', 'page-edit', 'page-delete',
            'media-upload', 'media-manage',
            'view-reports', 'view-analytics',
            'subscription-view', 'subscription-manage',
            'billing-view', 'billing-manage',
            'ticket-view', 'ticket-create', 'ticket-manage',
            'settings-manage',
            // intentionally not granting 'system-manage' to admin
        ]);

        $editor->syncPermissions([
            'access-admin', 'view-dashboard', 'manage-content',
            'blog-view', 'blog-create', 'blog-edit', 'blog-delete', 'blog-publish',
            'page-view', 'page-create', 'page-edit', 'page-delete',
            'media-upload', 'media-manage',
            'comment-view', 'comment-moderate',
            'view-reports',
        ]);

        $author->syncPermissions([
            'blog-view', 'blog-create', 'blog-edit',
            'media-upload',
            'comment-create',
            'page-view',
        ]);

        $contributor->syncPermissions([
            'blog-view', 'blog-create',
            'comment-create',
        ]);

        $moderator->syncPermissions([
            'comment-view', 'comment-moderate', 'comment-delete',
        ]);

        $support->syncPermissions([
            'ticket-view', 'ticket-create', 'ticket-manage',
            'subscription-view',
        ]);

        $analyst->syncPermissions([
            'view-reports', 'view-analytics',
        ]);

        $accountant->syncPermissions([
            'billing-view', 'view-reports',
        ]);

        $subscriber->syncPermissions([
            'subscription-view',
            'blog-view', 'comment-create',
            'page-view', 'ticket-create',
        ]);

        $blogReader->syncPermissions([
            'blog-view', 'comment-create',
        ]);

        // Guest: minimal access
        $guest->syncPermissions([
            'blog-view',
        ]);
    }
}
