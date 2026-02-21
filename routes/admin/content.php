<?php

use App\Domain\Content\Pages\Presentation\Http\Controllers\Admin\PagesController;
use App\Domain\Content\Presentation\Http\Controllers\Admin\NavigationController;
use App\Domain\Content\Presentation\Http\Controllers\Admin\ContentTemplatesController;
use App\Domain\Content\Posts\Presentation\Http\Controllers\Admin\CategoriesController;
use App\Domain\Content\Posts\Presentation\Http\Controllers\Admin\ImageUploadController;
use App\Domain\Content\Posts\Presentation\Http\Controllers\Admin\PostsController;
use App\Domain\Content\Posts\Presentation\Http\Controllers\Admin\TagsController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/content')
    ->name('admin.content.')
    ->middleware(['auth', 'permission:manage-content'])
    ->group(function () {
        Route::get('/', [PostsController::class, 'index'])->name('index');

        Route::resource('posts', PostsController::class);
        Route::post('posts/{post}/restore', [PostsController::class, 'restore'])->name('posts.restore');
        Route::delete('posts/{post}/force-delete', [PostsController::class, 'forceDestroy'])->name('posts.force-destroy');

        Route::resource('pages', PagesController::class);
        Route::post('pages/{page}/restore', [PagesController::class, 'restore'])->name('pages.restore');
        Route::delete('pages/{page}/force-delete', [PagesController::class, 'forceDestroy'])->name('pages.force-destroy');
        Route::post('pages/{page}/set-homepage', [PagesController::class, 'setHomepage'])->name('pages.set-homepage');

        Route::resource('categories', CategoriesController::class);
        Route::post('categories/move', [CategoriesController::class, 'move'])->name('categories.move');
        Route::resource('tags', TagsController::class);

        // Navigation Management
        Route::resource('navigation', NavigationController::class)->except(['show', 'create']);
        Route::post('navigation/reorder', [NavigationController::class, 'reorder'])->name('navigation.reorder');

        // Call-To-Action manager (TODO: Implement CallToActionsController)
        // Route::resource('ctas', CallToActionsController::class);
        // Route::post('ctas/{cta}/clone', [CallToActionsController::class, 'clone'])->name('ctas.clone');
        // Route::post('ctas/{cta}/toggle-active', [CallToActionsController::class, 'toggleActive'])->name('ctas.toggle');

        // CTA Settings (TODO: Implement CtaSettingsController)
        // Route::get('cta-settings', [CtaSettingsController::class, 'index'])->name('cta-settings.index');
        // Route::post('cta-settings', [CtaSettingsController::class, 'update'])->name('cta-settings.update');

        // Editorial board & APIs (TODO: Implement EditorialController)
        // Route::get('editorial', [EditorialController::class, 'board'])->name('editorial.board');
        // Route::get('editorial/posts/{post}/meta', [EditorialController::class, 'metaShow'])->name('editorial.meta.show');
        // Route::post('editorial/posts/{post}/meta', [EditorialController::class, 'metaUpdate'])->name('editorial.meta.update');
        // Route::post('editorial/change-status', [EditorialController::class, 'changeStatus'])->name('editorial.status');
        // Route::get('editorial/suggest-links', [EditorialController::class, 'suggestLinks'])->name('editorial.suggest-links');
        // Route::post('editorial/insert-link', [EditorialController::class, 'insertLink'])->name('editorial.insert-link');
        // Route::get('editorial/posts/{post}/references', [EditorialController::class, 'referencesIndex'])->name('editorial.references.index');
        // Route::post('editorial/posts/{post}/references', [EditorialController::class, 'referencesStore'])->name('editorial.references.store');
        // Route::put('editorial/posts/{post}/references/{reference}', [EditorialController::class, 'referencesUpdate'])->name('editorial.references.update');
        // Route::delete('editorial/posts/{post}/references/{reference}', [EditorialController::class, 'referencesDestroy'])->name('editorial.references.destroy');

        // Revisions (JSON)
        Route::get('posts/{post}/revisions', [PostsController::class, 'revisions'])->name('posts.revisions');
        Route::get('posts/{post}/revisions/summary', [PostsController::class, 'revisionsSummary'])->name('posts.revisions.summary');
        Route::post('posts/{post}/revisions/{revision}/restore', [PostsController::class, 'restoreRevision'])->name('posts.revisions.restore');

        // Content Templates
        Route::resource('templates', ContentTemplatesController::class);
        Route::post('templates/{template}/duplicate', [ContentTemplatesController::class, 'duplicate'])->name('templates.duplicate');
        Route::post('templates/{template}/toggle-active', [ContentTemplatesController::class, 'toggleActive'])->name('templates.toggle-active');
        Route::get('templates/{template}/preview', [ContentTemplatesController::class, 'preview'])->name('templates.preview');

        // Media uploads
        Route::post('images/upload', [ImageUploadController::class, 'store'])->name('images.upload');
    });
