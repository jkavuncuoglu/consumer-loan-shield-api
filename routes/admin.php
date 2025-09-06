<?php

use App\Domain\Admin\Settings\Presentation\Http\Controllers\CaptchaSettingsController;
use App\Domain\Admin\Settings\Presentation\Http\Controllers\DashboardController;
use App\Domain\Admin\Settings\Presentation\Http\Controllers\ReportsController;
use App\Domain\Admin\Settings\Presentation\Http\Controllers\RolesPermissionsController;
use App\Domain\Admin\Settings\Presentation\Http\Controllers\SettingsController;
use App\Domain\Users\Presentation\Http\Controllers\Settings\UsersController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware(['auth:web', 'permission:access-admin'])->group(function () {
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
    Route::get('/settings/users/create', [UsersController::class, 'create'])->middleware('permission:manage-users')->name('settings.users.create');
    Route::post('/settings/users', [UsersController::class, 'store'])->middleware('permission:manage-users')->name('settings.users.store');
    Route::get('/settings/users/{user}', [UsersController::class, 'edit'])->middleware('permission:manage-users')->name('settings.users.edit');
    Route::patch('/settings/users/{user}', [UsersController::class, 'update'])->middleware('permission:manage-users')->name('settings.users.update');
    Route::patch('/settings/users/{user}/role', [UsersController::class, 'updateRole'])->middleware('permission:manage-roles')->name('settings.users.updateRole');
    Route::post('/settings/users/{user}/disable-2fa', [UsersController::class, 'disableTwoFactor'])->middleware('permission:manage-users')->name('settings.users.disable2fa');
    Route::delete('/settings/users/{user}', [UsersController::class, 'destroy'])->middleware('permission:manage-users')->name('settings.users.destroy');
    Route::delete('/settings/users/{user}/force', [UsersController::class, 'forceDestroy'])->middleware('permission:manage-users')->name('settings.users.forceDestroy');
    Route::patch('/settings/users/{user}/restore', [UsersController::class, 'restore'])->middleware('permission:manage-users')->name('settings.users.restore');

    // Admin API token management for a user
    Route::get('/settings/users/{user}/tokens', [UsersController::class, 'tokens'])->middleware('permission:manage-users')->name('settings.users.tokens.index');
    Route::post('/settings/users/{user}/tokens', [UsersController::class, 'storeToken'])->middleware('permission:manage-users')->name('settings.users.tokens.store');
    Route::patch('/settings/users/{user}/tokens/{tokenId}', [UsersController::class, 'updateToken'])->middleware('permission:manage-users')->name('settings.users.tokens.update');
    Route::delete('/settings/users/{user}/tokens/{tokenId}', [UsersController::class, 'destroyToken'])->middleware('permission:manage-users')->name('settings.users.tokens.destroy');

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
