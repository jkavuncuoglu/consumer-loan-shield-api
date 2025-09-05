<?php

namespace App\Http\Controllers\Admin;

use App\Domains\Users\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class UsersController
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->toString();

        $users = User::query()
            ->when($search, function ($q) use ($search) {
                $q->where(function ($q) use ($search) {
                    $q->where('first_name', 'like', "%{$search}%")
                      ->orWhere('last_name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('username', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString()
            ->through(function (User $user) {
                return [
                    'id' => $user->id,
                    'name' => trim($user->first_name.' '.$user->last_name),
                    'email' => $user->email,
                    'roles' => $user->getRoleNames(),
                    'created_at' => $user->created_at?->toDateTimeString(),
                ];
            });

        return Inertia::render('admin/settings/Users/Users', [
            'title' => 'Manage Users',
            'users' => $users,
            'roles' => Role::pluck('name'),
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/settings/Users/Create');
    }

    public function edit(User $id)
    {
        return Inertia::render('admin/settings/Users/Edit', [
            'user' => $id,
        ]);
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', 'string', 'exists:roles,name'],
        ]);

        // For simplicity: sync to a single role
        $user->syncRoles([$data['role']]);

        return back()->with('success', 'User role updated');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $user->delete();
        return back()->with('success', 'User deleted');
    }
}
