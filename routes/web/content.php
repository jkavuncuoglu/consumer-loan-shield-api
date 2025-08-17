<?php

use App\Domains\Content\Http\Controllers\Web\BlogController;
use Illuminate\Support\Facades\Route;

Route::prefix('blog')->name('blog.')->group(function () {
    Route::get('/', [BlogController::class, 'index'])->name('index');

    // Specific routes first to avoid collisions
    Route::get('/search', [BlogController::class, 'search'])->name('search');
    Route::get('/categories', [BlogController::class, 'categories'])->name('categories');
    Route::get('/tags', [BlogController::class, 'tags'])->name('tags');

    // Feed API for infinite scroll
    Route::get('/api/posts', [BlogController::class, 'postsFeed'])->name('posts.feed');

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
