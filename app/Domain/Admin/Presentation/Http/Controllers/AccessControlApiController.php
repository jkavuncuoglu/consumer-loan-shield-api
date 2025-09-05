<?php

namespace App\Domain\Admin\Presentation\Http\Controllers;

use App\Domain\Users\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AccessControlApiController extends Controller
{
    public function bootstrap(Request $request)
    {
        $guard = config('auth.defaults.guard', 'web');

        $users = User::query()
            ->select('id', 'first_name', 'last_name', 'email')
            ->with(['roles' => function ($q) use ($guard) {
                $q->select('id', 'name', 'guard_name')->where('guard_name', $guard);
            }])
            ->orderBy('id', 'desc')
            ->limit(100)
            ->get()
            ->map(function ($u) {
                return [
                    'id' => $u->id,
                    'name' => trim(($u->first_name ?? '') . ' ' . ($u->last_name ?? '')) ?: $u->email,
                    'email' => $u->email,
                    'roles' => $u->roles->map(fn ($r) => ['id' => $r->id, 'name' => $r->name])->all(),
                ];
            });

        $roles = Role::query()->where('guard_name', $guard)->orderBy('name')->get()
            ->map(function ($r) {
                return [
                    'id' => $r->id,
                    'name' => $r->name,
                    'permissions' => $r->permissions->pluck('name')->values()->all(),
                ];
            });

        $permissions = Permission::query()->where('guard_name', $guard)->orderBy('name')->pluck('name')->values();
        $permissionsFull = Permission::query()->where('guard_name', $guard)->orderBy('name')->get(['id','name'])
            ->map(fn ($p) => ['id' => $p->id, 'name' => $p->name])
            ->values();

        return response()->json([
            'users' => $users,
            'roles' => $roles,
            'permissions' => $permissions,
            'permissions_full' => $permissionsFull,
        ]);
    }

    public function storeRole(Request $request)
    {
        $guard = config('auth.defaults.guard', 'web');
        $data = Validator::validate($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'permissions' => ['array'],
            'permissions.*' => ['string'],
        ]);
        $role = Role::findOrCreate($data['name'], $guard);
        if (!empty($data['permissions'])) {
            $perms = Permission::whereIn('name', $data['permissions'])->where('guard_name', $guard)->get();
            $role->syncPermissions($perms);
        }

        return response()->json(['id' => $role->id, 'name' => $role->name], 201);
    }

    public function updateRole(Request $request, int $id)
    {
        $guard = config('auth.defaults.guard', 'web');
        $data = Validator::validate($request->all(), [
            'name' => ['sometimes', 'string', 'max:255'],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['string'],
        ]);
        $role = Role::query()->where('guard_name', $guard)->findOrFail($id);
        if (array_key_exists('name', $data) && $data['name'] !== $role->name) {
            $role->name = $data['name'];
            $role->save();
        }
        if (array_key_exists('permissions', $data)) {
            $perms = Permission::whereIn('name', $data['permissions'] ?? [])->where('guard_name', $guard)->get();
            $role->syncPermissions($perms);
        }

        return response()->json(['status' => 'ok']);
    }

    public function deleteRole(int $id)
    {
        $guard = config('auth.defaults.guard', 'web');
        $role = Role::query()->where('guard_name', $guard)->findOrFail($id);
        $role->delete();

        return response()->json(['status' => 'ok']);
    }

    public function storePermission(Request $request)
    {
        $guard = config('auth.defaults.guard', 'web');
        $data = Validator::validate($request->all(), [
            'name' => ['required', 'string', 'max:255'],
        ]);
        $perm = Permission::findOrCreate($data['name'], $guard);

        return response()->json(['id' => $perm->id, 'name' => $perm->name], 201);
    }

    public function deletePermission(int $id)
    {
        $guard = config('auth.defaults.guard', 'web');
        $perm = Permission::query()->where('guard_name', $guard)->findOrFail($id);
        $perm->delete();

        return response()->json(['status' => 'ok']);
    }

    public function syncUserRoles(Request $request, int $id)
    {
        $guard = config('auth.defaults.guard', 'web');
        $data = Validator::validate($request->all(), [
            'roles' => ['required', 'array'],
            'roles.*' => ['string'],
        ]);
        $user = User::query()->findOrFail($id);
        $roles = Role::query()->where('guard_name', $guard)->whereIn('name', $data['roles'])->get();
        $user->syncRoles($roles);

        return response()->json(['status' => 'ok']);
    }
}
