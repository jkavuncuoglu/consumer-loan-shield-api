<?php

use App\Domains\CallToAction\Http\Controllers\Admin\CallToActionsController;
use App\Domains\CallToAction\Http\Controllers\Admin\CtaSettingsController;
use App\Domains\Content\Http\Controllers\Admin\CategoriesController;
use App\Domains\Content\Http\Controllers\Admin\ImageUploadController;
use App\Domains\Content\Http\Controllers\Admin\PostsController;
use App\Domains\Content\Http\Controllers\Admin\TagsController;
use App\Domains\Editorial\Http\Controllers\Admin\EditorialController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/content')
    ->name('admin.content.')
    ->middleware(['auth', 'permission:manage-content'])
    ->group(function () {
        Route::get('/', [PostsController::class, 'index'])->name('index');

        Route::resource('posts', PostsController::class);
        Route::post('posts/{post}/restore', [PostsController::class, 'restore'])->name('posts.restore');
        Route::delete('posts/{post}/force-delete', [PostsController::class, 'forceDestroy'])->name('posts.force-destroy');

        Route::resource('categories', CategoriesController::class);
        Route::post('categories/move', [CategoriesController::class, 'move'])->name('categories.move');
        Route::resource('tags', TagsController::class);

        // Call-To-Action manager
        Route::resource('ctas', CallToActionsController::class);
        Route::post('ctas/{cta}/clone', [CallToActionsController::class, 'clone'])->name('ctas.clone');
        Route::post('ctas/{cta}/toggle-active', [CallToActionsController::class, 'toggleActive'])->name('ctas.toggle');

        // CTA Settings
        Route::get('cta-settings', [CtaSettingsController::class, 'index'])->name('cta-settings.index');
        Route::post('cta-settings', [CtaSettingsController::class, 'update'])->name('cta-settings.update');

        // Editorial board & APIs
        Route::get('editorial', [EditorialController::class, 'board'])->name('editorial.board');
        Route::get('editorial/posts/{post}/meta', [EditorialController::class, 'metaShow'])->name('editorial.meta.show');
        Route::post('editorial/posts/{post}/meta', [EditorialController::class, 'metaUpdate'])->name('editorial.meta.update');
        Route::post('editorial/change-status', [EditorialController::class, 'changeStatus'])->name('editorial.status');
        Route::get('editorial/suggest-links', [EditorialController::class, 'suggestLinks'])->name('editorial.suggest-links');
        Route::post('editorial/insert-link', [EditorialController::class, 'insertLink'])->name('editorial.insert-link');
        Route::get('editorial/posts/{post}/references', [EditorialController::class, 'referencesIndex'])->name('editorial.references.index');
        Route::post('editorial/posts/{post}/references', [EditorialController::class, 'referencesStore'])->name('editorial.references.store');
        Route::put('editorial/posts/{post}/references/{reference}', [EditorialController::class, 'referencesUpdate'])->name('editorial.references.update');
        Route::delete('editorial/posts/{post}/references/{reference}', [EditorialController::class, 'referencesDestroy'])->name('editorial.references.destroy');

        // Revisions (JSON)
        Route::get('posts/{post}/revisions', [PostsController::class, 'revisions'])->name('posts.revisions');
        Route::get('posts/{post}/revisions/summary', [PostsController::class, 'revisionsSummary'])->name('posts.revisions.summary');
        Route::post('posts/{post}/revisions/{revision}/restore', [PostsController::class, 'restoreRevision'])->name('posts.revisions.restore');

        // Media uploads
        Route::post('images/upload', [ImageUploadController::class, 'store'])->name('images.upload');
    });
