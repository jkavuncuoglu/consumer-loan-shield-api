<?php

namespace Tests\Feature\Admin;

use App\Domain\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminPermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Seed roles and permissions for testing
        $this->artisan('db:seed', ['--class' => 'Database\Seeders\RolesAndPermissionsSeeder']);
    }

    public function test_admin_user_accesses_dashboard()
    {
        // Create a user with admin role
        $user = User::factory()->create();
        $user->assignRole('admin');

        $response = $this->actingAs($user)->get('/admin');

        $response->assertStatus(200);
    }

    public function test_superadmin_accesses_admin_routes()
    {
        // Create a user with superadmin role
        $user = User::factory()->create();
        $user->assignRole('superadmin');

        // Test dashboard access
        $response = $this->actingAs($user)->get('/admin');
        $response->assertStatus(200);

        // Test settings access
        $response = $this->actingAs($user)->get('/admin/settings/site');
        $response->assertStatus(200);

        // Test users management access
        $response = $this->actingAs($user)->get('/admin/settings/users');
        $response->assertStatus(200);
    }

    public function test_non_admin_user_gets_403()
    {
        // Create a user with subscriber role (no admin access)
        $user = User::factory()->create();
        $user->assignRole('subscriber');

        $response = $this->actingAs($user)->get('/admin');

        $response->assertStatus(403);
    }

    public function test_unauthenticated_user_redirected_to_login()
    {
        $response = $this->get('/admin');

        $response->assertRedirect('/login');
    }

    public function test_user_without_access_admin_permission()
    {
        // Create a user with no roles (should have no permissions)
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/admin');

        $response->assertStatus(403);
    }

    public function test_editor_role_has_limited_access()
    {
        // Create a user with editor role
        $user = User::factory()->create();
        $user->assignRole('editor');

        // Editor should have access to admin dashboard
        $response = $this->actingAs($user)->get('/admin');
        $response->assertStatus(200);

        // But should NOT have access to user management
        $response = $this->actingAs($user)->get('/admin/settings/users');
        $response->assertStatus(403);
    }

    public function test_guest_role_has_minimal_access()
    {
        // Create a user with guest role
        $user = User::factory()->create();
        $user->assignRole('guest');

        // Guest should NOT have access to admin dashboard
        $response = $this->actingAs($user)->get('/admin');
        $response->assertStatus(403);
    }

    public function test_invalid_role_assignment_fails()
    {
        $user = User::factory()->create();

        // This should throw an exception for non-existent role
        $this->expectException(\Spatie\Permission\Exceptions\RoleDoesNotExist::class);
        $user->assignRole('non-existent-role');
    }

    public function test_specific_permission_requirements_for_admin_routes()
    {
        $user = User::factory()->create();
        
        // Create a custom role with access-admin and view-dashboard permissions
        $customRole = Role::create(['name' => 'custom-admin']);
        $customRole->givePermissionTo(['access-admin', 'view-dashboard']);
        $user->assignRole('custom-admin');

        // Should access admin dashboard (needs both access-admin and view-dashboard)
        $response = $this->actingAs($user)->get('/admin');
        $response->assertStatus(200);

        // But should NOT access settings (requires settings-manage permission)
        $response = $this->actingAs($user)->get('/admin/settings/site');
        $response->assertStatus(403);
    }

    public function test_settings_manage_permission_required_for_site_settings()
    {
        $user = User::factory()->create();
        
        // Give user access-admin and view-dashboard but not settings-manage
        $user->givePermissionTo(['access-admin', 'view-dashboard']);

        // Should access admin dashboard
        $response = $this->actingAs($user)->get('/admin');
        $response->assertStatus(200);

        // But should NOT access site settings
        $response = $this->actingAs($user)->get('/admin/settings/site');
        $response->assertStatus(403);
    }

    public function test_manage_users_permission_required_for_user_management()
    {
        $user = User::factory()->create();
        
        // Give user access-admin but not manage-users
        $user->givePermissionTo(['access-admin', 'view-dashboard']);

        // Should access admin dashboard
        $response = $this->actingAs($user)->get('/admin');
        $response->assertStatus(200);

        // But should NOT access user management
        $response = $this->actingAs($user)->get('/admin/settings/users');
        $response->assertStatus(403);
    }

    public function test_role_hierarchy_permissions()
    {
        // Test that superadmin has all permissions
        $superadmin = User::factory()->create();
        $superadmin->assignRole('superadmin');

        $this->assertTrue($superadmin->hasPermissionTo('access-admin'));
        $this->assertTrue($superadmin->hasPermissionTo('view-dashboard'));
        $this->assertTrue($superadmin->hasPermissionTo('manage-users'));
        $this->assertTrue($superadmin->hasPermissionTo('settings-manage'));
        $this->assertTrue($superadmin->hasPermissionTo('manage-roles'));

        // Test that admin has expected permissions
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->assertTrue($admin->hasPermissionTo('access-admin'));
        $this->assertTrue($admin->hasPermissionTo('view-dashboard'));
        $this->assertTrue($admin->hasPermissionTo('manage-users'));
        $this->assertTrue($admin->hasPermissionTo('settings-manage'));
        $this->assertFalse($admin->hasPermissionTo('system-manage')); // Admin should not have system-manage

        // Test that subscriber has limited permissions
        $subscriber = User::factory()->create();
        $subscriber->assignRole('subscriber');

        $this->assertFalse($subscriber->hasPermissionTo('access-admin'));
        $this->assertFalse($subscriber->hasPermissionTo('manage-users'));
        $this->assertTrue($subscriber->hasPermissionTo('subscription-view'));
    }
}