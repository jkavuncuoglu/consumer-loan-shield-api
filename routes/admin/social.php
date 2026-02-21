<?php

// TODO: Implement SocialPublishing domain controllers
// use App\Domain\SocialPublishing\Http\Controllers\Admin\SocialAccountsController;
// use App\Domain\SocialPublishing\Http\Controllers\Admin\SocialManagerController;
// use App\Domain\SocialPublishing\Http\Controllers\Admin\SocialPostsController;
// use Illuminate\Support\Facades\Route;

// TODO: Uncomment once SocialPublishing domain is implemented
/*
Route::prefix('admin/social')
    ->name('admin.social.')
    ->middleware(['auth'])
    ->group(function () {
        // Pages
        Route::get('/', [SocialManagerController::class, 'calendar'])
            ->middleware('permission:social.view')
            ->name('calendar');

        Route::get('/queue', [SocialManagerController::class, 'queue'])
            ->middleware('permission:social.view')
            ->name('queue');

        Route::get('/accounts', [SocialAccountsController::class, 'index'])
            ->middleware('permission:social.accounts.manage')
            ->name('accounts');

        // JSON endpoints and CRUD
        Route::get('/posts', [SocialPostsController::class, 'index'])
            ->middleware('permission:social.view')
            ->name('posts.index');

        Route::post('/posts', [SocialPostsController::class, 'store'])
            ->middleware('permission:social.queue.manage')
            ->name('posts.store');

        Route::patch('/posts/{post}', [SocialPostsController::class, 'update'])
            ->middleware('permission:social.queue.manage')
            ->name('posts.update');

        Route::delete('/posts/{post}', [SocialPostsController::class, 'destroy'])
            ->middleware('permission:social.queue.manage')
            ->name('posts.destroy');

        // Accounts basic connect/disconnect (placeholder for OAuth)
        Route::post('/accounts/connect', [SocialAccountsController::class, 'connect'])
            ->middleware('permission:social.accounts.manage')
            ->name('accounts.connect');

        Route::delete('/accounts/{account}', [SocialAccountsController::class, 'destroy'])
            ->middleware('permission:social.accounts.manage')
            ->name('accounts.destroy');
    });
*/
