<?php

use App\Domains\SocialPublishing\Http\Controllers\Admin\SocialManagerController;
use App\Domains\SocialPublishing\Http\Controllers\Admin\SocialPostsController;
use App\Domains\SocialPublishing\Http\Controllers\Admin\SocialAccountsController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/social')
    ->name('admin.social.')
    ->middleware(['auth', 'role:admin|superadmin|editor'])
    ->group(function () {
        // Pages
        Route::get('/', [SocialManagerController::class, 'calendar'])->name('calendar');
        Route::get('/queue', [SocialManagerController::class, 'queue'])->name('queue');
        Route::get('/accounts', [SocialAccountsController::class, 'index'])->name('accounts');

        // JSON endpoints and CRUD
        Route::get('/posts', [SocialPostsController::class, 'index'])->name('posts.index');
        Route::post('/posts', [SocialPostsController::class, 'store'])->name('posts.store');
        Route::patch('/posts/{post}', [SocialPostsController::class, 'update'])->name('posts.update');
        Route::delete('/posts/{post}', [SocialPostsController::class, 'destroy'])->name('posts.destroy');

        // Accounts basic connect/disconnect (placeholder for OAuth)
        Route::post('/accounts/connect', [SocialAccountsController::class, 'connect'])->name('accounts.connect');
        Route::delete('/accounts/{account}', [SocialAccountsController::class, 'destroy'])->name('accounts.destroy');
    });
