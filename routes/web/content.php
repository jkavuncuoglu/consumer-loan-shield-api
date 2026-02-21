<?php

use App\Domain\Content\Posts\Presentation\Http\Controllers\Web\BlogController;
use Illuminate\Support\Facades\Route;

Route::prefix('blog')->name('blog.')->group(function () {
    Route::get('/', [BlogController::class, 'index'])->name('index');

    // Feed API for infinite scroll
    Route::get('/api/posts', [BlogController::class, 'postsFeed'])->name('posts.feed');

    // Comments API
    Route::get('/api/posts/{slug}/comments', [\App\Domain\Content\Posts\Presentation\Http\Controllers\Web\CommentsController::class, 'index'])->name('posts.comments.index');
    Route::post('/api/posts/{slug}/comments', [\App\Domain\Content\Posts\Presentation\Http\Controllers\Web\CommentsController::class, 'store'])
        ->middleware(['auth', 'permission:comment-create', 'throttle:3,1'])
        ->name('posts.comments.store');

    // Single taxonomy pages
    Route::get('/category/{slug}', [BlogController::class, 'category'])->name('category');
    Route::get('/tag/{slug}', [BlogController::class, 'tag'])->name('tag');

    // Post show with path supporting optional category/subcategory segments
    // Exclude reserved prefixes to avoid collisions with other routes
    Route::get('/{path}', [BlogController::class, 'show'])
        ->where('path', '^(?!(category|tag|search|categories|tags|api)(/|$)).+')
        ->name('post');
});

Route::get('/sitemap.xml', [BlogController::class, 'sitemap'])->name('sitemap');
Route::get('/feed.xml', [BlogController::class, 'feedXml'])->name('feed');
