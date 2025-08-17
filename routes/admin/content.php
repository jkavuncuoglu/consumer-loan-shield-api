<?php

use App\Domains\Content\Http\Controllers\Admin\CategoriesController;
use App\Domains\Content\Http\Controllers\Admin\PostsController;
use App\Domains\Content\Http\Controllers\Admin\TagsController;
use App\Domains\Content\Http\Controllers\Admin\ImageUploadController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/content')
    ->name('admin.content.')
    ->middleware(['auth', 'role:admin|superadmin|editor'])
    ->group(function () {
        Route::get('/', [PostsController::class, 'index'])->name('index');

        Route::resource('posts', PostsController::class);
        Route::post('posts/{post}/restore', [PostsController::class, 'restore'])->name('posts.restore');

        Route::resource('categories', CategoriesController::class);
        Route::post('categories/move', [CategoriesController::class, 'move'])->name('categories.move');
        Route::resource('tags', TagsController::class);

        // Revisions (JSON)
        Route::get('posts/{post}/revisions', [PostsController::class, 'revisions'])->name('posts.revisions');
        Route::get('posts/{post}/revisions/summary', [PostsController::class, 'revisionsSummary'])->name('posts.revisions.summary');
        Route::post('posts/{post}/revisions/{revision}/restore', [PostsController::class, 'restoreRevision'])->name('posts.revisions.restore');

        // Media uploads
        Route::post('images/upload', [ImageUploadController::class, 'store'])->name('images.upload');
    });
