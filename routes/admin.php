<?php

use App\Http\Controllers\Admin\CaptchaSettingsController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ReportsController;
use App\Http\Controllers\Admin\RolesPermissionsController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UsersController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware(['auth', 'permission:access-admin'])->group(function () {
    Route::get('/', DashboardController::class)->middleware('permission:view-dashboard')->name('dashboard');

    // Settings hub → redirect to Site Settings
    Route::redirect('/settings', '/admin/settings/site')->name('settings.index');

    // Site Settings (site name, maintenance mode, default dark)
    Route::get('/settings/site', [SettingsController::class, 'index'])->middleware('permission:settings-manage')->name('settings.site.index');
    Route::post('/settings/site', [SettingsController::class, 'update'])->middleware('permission:settings-manage')->name('settings.site.update');

    // Security/CAPTCHA under Settings
    Route::get('/settings/security/captcha', [CaptchaSettingsController::class, 'index'])->middleware('permission:settings-manage')->name('settings.security.captcha.index');
    Route::post('/settings/security/captcha', [CaptchaSettingsController::class, 'update'])->middleware('permission:settings-manage')->name('settings.security.captcha.update');

    // Manage Users under Settings
    Route::get('/settings/users', [UsersController::class, 'index'])->middleware('permission:manage-users')->name('settings.users.index');
    Route::patch('/settings/users/{user}/role', [UsersController::class, 'updateRole'])->middleware('permission:manage-roles')->name('settings.users.updateRole');
    Route::delete('/settings/users/{user}', [UsersController::class, 'destroy'])->middleware('permission:manage-users')->name('settings.users.destroy');

    // Roles & Permissions (beneath Manage Users)
    Route::get('/settings/users/roles-permissions', [RolesPermissionsController::class, 'index'])
        ->middleware('permission:manage-roles')
        ->name('settings.users.roles-permissions');
    Route::post('/settings/users/roles-permissions/role', [RolesPermissionsController::class, 'storeRole'])
        ->middleware('permission:manage-roles')
        ->name('settings.users.roles-permissions.role.store');
    Route::patch('/settings/users/roles-permissions/role/{role}', [RolesPermissionsController::class, 'updateRole'])
        ->middleware('permission:manage-roles')
        ->name('settings.users.roles-permissions.role.update');
    Route::delete('/settings/users/roles-permissions/role/{role}', [RolesPermissionsController::class, 'destroyRole'])
        ->middleware('permission:manage-roles')
        ->name('settings.users.roles-permissions.role.destroy');
    Route::post('/settings/users/roles-permissions/role/{role}/permissions', [RolesPermissionsController::class, 'syncRolePermissions'])
        ->middleware('permission:manage-roles')
        ->name('settings.users.roles-permissions.role.permissions.sync');

    // Reports
    Route::get('/reports', [ReportsController::class, 'index'])->middleware('permission:view-reports')->name('reports.index');
});

require __DIR__.'/admin/content.php';
require __DIR__.'/admin/media.php';
require __DIR__.'/admin/social.php';
