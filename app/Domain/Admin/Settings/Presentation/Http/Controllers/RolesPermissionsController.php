<?php

namespace App\Domain\Admin\Settings\Presentation\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesPermissionsController
{
    public function index(): Response
    {
        $roles = Role::with('permissions:id,name')->orderBy('name')->get()->map(function (Role $role) {
            return [
                'id' => $role->id,
                'name' => $role->name,
                'permissions' => $role->permissions->pluck('name'),
            ];
        });

        $permissions = Permission::orderBy('name')->pluck('name');

        return Inertia::render('admin/settings/RolesPermissions', [
            'title' => 'Roles & Permissions',
            'roles' => $roles,
            'permissions' => $permissions,
            'success' => session('success'),
        ]);
    }

    public function storeRole(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:roles,name'],
        ]);

        Role::create(['name' => $data['name']]);

        return back()->with('success', 'Role created');
    }

    public function updateRole(Request $request, Role $role): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:roles,name,' . $role->id],
        ]);

        // Prevent renaming reserved role if desired
        if (in_array($role->name, ['superadmin'])) {
            // allow rename only if explicitly changing to same name
            if ($data['name'] !== $role->name) {
                return back()->with('success', 'Reserved role cannot be renamed');
            }
        }

        $role->name = $data['name'];
        $role->save();

        return back()->with('success', 'Role updated');
    }

    public function destroyRole(Role $role): RedirectResponse
    {
        if (in_array($role->name, ['superadmin'])) {
            return back()->with('success', 'Reserved role cannot be deleted');
        }

        $role->delete();

        return back()->with('success', 'Role deleted');
    }

    public function syncRolePermissions(Request $request, Role $role): RedirectResponse
    {
        $data = $request->validate([
            'permissions' => ['array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $role->syncPermissions($data['permissions'] ?? []);

        return back()->with('success', 'Permissions updated');
    }
}
