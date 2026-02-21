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

            // Expanded domain permissions: Content, Editorial, Media, Social Publishing
            // Content
            'content-view','content-create','content-edit','content-delete','content-publish',
            // Editorial
            'editorial-approve','editorial-schedule','editorial-manage',
            // Media granular (view/edit/delete already implicit with manage, but explicit for clarity)
            'media-view','media-edit','media-delete',
            // Social Publishing
            'social-view','social-publish','social-schedule','social-manage-accounts','social-delete',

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

            // API Tokens granular permissions
            'api-tokens.view',
            'api-tokens.create',
            'api-tokens.update',
            'api-tokens.delete',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        // Create roles (idempotent)
        $superadmin = Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $editor = Role::firstOrCreate(['name' => 'editor', 'guard_name' => 'web']);
        $author = Role::firstOrCreate(['name' => 'author', 'guard_name' => 'web']);
        $contributor = Role::firstOrCreate(['name' => 'contributor', 'guard_name' => 'web']);
        $moderator = Role::firstOrCreate(['name' => 'moderator', 'guard_name' => 'web']);
        $support = Role::firstOrCreate(['name' => 'support', 'guard_name' => 'web']);
        $analyst = Role::firstOrCreate(['name' => 'analyst', 'guard_name' => 'web']);
        $accountant = Role::firstOrCreate(['name' => 'accountant', 'guard_name' => 'web']);
        $subscriber = Role::firstOrCreate(['name' => 'subscriber', 'guard_name' => 'web']);
        $blogReader = Role::firstOrCreate(['name' => 'blog-reader', 'guard_name' => 'web']);
        $guest = Role::firstOrCreate(['name' => 'guest', 'guard_name' => 'web']);

        // Assign permissions per role
        $superadmin->syncPermissions(Permission::all());

        $admin->syncPermissions([
            'access-admin', 'view-dashboard',
            'manage-users', 'manage-roles', 'manage-permissions',
            'manage-content',
            'blog-view', 'blog-create', 'blog-edit', 'blog-delete', 'blog-publish',
            'comment-view', 'comment-create', 'comment-edit', 'comment-delete', 'comment-moderate',
            'page-view', 'page-create', 'page-edit', 'page-delete',
            'media-upload', 'media-manage', 'media-view','media-edit','media-delete',
            // Domains
            'content-view','content-create','content-edit','content-delete','content-publish',
            'editorial-approve','editorial-schedule','editorial-manage',
            'social-view','social-publish','social-schedule','social-manage-accounts','social-delete',
            'view-reports', 'view-analytics',
            'subscription-view', 'subscription-manage',
            'billing-view', 'billing-manage',
            'ticket-view', 'ticket-create', 'ticket-manage',
            'settings-manage',
            // API tokens
            'api-tokens.view','api-tokens.create','api-tokens.update','api-tokens.delete',
            // intentionally not granting 'system-manage' to admin
        ]);

        $editor->syncPermissions([
            'access-admin', 'view-dashboard', 'manage-content',
            'blog-view', 'blog-create', 'blog-edit', 'blog-delete', 'blog-publish',
            'page-view', 'page-create', 'page-edit', 'page-delete',
            'media-upload', 'media-manage', 'media-view','media-edit','media-delete',
            'comment-view', 'comment-moderate',
            // Domains
            'content-view','content-create','content-edit','content-delete','content-publish',
            'editorial-approve','editorial-schedule','editorial-manage',
            'social-view','social-publish','social-schedule',
            'view-reports',
        ]);

        $author->syncPermissions([
            'blog-view', 'blog-create', 'blog-edit',
            'media-upload','media-view',
            'comment-create',
            'page-view',
            // Domains
            'content-view','content-create','content-edit',
        ]);

        $contributor->syncPermissions([
            'blog-view', 'blog-create',
            'comment-create',
            // Domains
            'content-view','content-create',
        ]);

        $moderator->syncPermissions([
            'comment-view', 'comment-moderate', 'comment-delete',
        ]);

        $support->syncPermissions([
            'ticket-view', 'ticket-create', 'ticket-manage',
            'subscription-view',
            'content-view',
        ]);

        $analyst->syncPermissions([
            'view-reports', 'view-analytics',
        ]);

        $accountant->syncPermissions([
            'billing-view', 'view-reports',
        ]);

        $subscriber->syncPermissions([
            'subscription-view',
            // basic token viewing for subscribers
            'api-tokens.view',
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
