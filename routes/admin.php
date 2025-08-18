<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ReportsController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UsersController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware(['auth', 'permission:access-admin'])->group(function () {
    Route::get('/', DashboardController::class)->middleware('permission:view-dashboard')->name('dashboard');

    Route::get('/users', [UsersController::class, 'index'])->middleware('permission:manage-users')->name('users.index');
    Route::patch('/users/{user}/role', [UsersController::class, 'updateRole'])->middleware('permission:manage-roles')->name('users.updateRole');

    Route::get('/settings', [SettingsController::class, 'index'])->middleware('permission:settings-manage')->name('settings.index');
    Route::post('/settings', [SettingsController::class, 'update'])->middleware('permission:settings-manage')->name('settings.update');

    Route::get('/reports', [ReportsController::class, 'index'])->middleware('permission:view-reports')->name('reports.index');
});

require __DIR__.'/admin/content.php';
require __DIR__.'/admin/media.php';
