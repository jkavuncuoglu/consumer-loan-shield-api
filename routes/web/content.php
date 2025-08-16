<?php

use App\Domains\Content\Http\Controllers\Web\BlogController;
use Illuminate\Support\Facades\Route;

Route::prefix('blog')->name('blog.')->group(function () {
    Route::get('/', [BlogController::class, 'index'])->name('index');
    Route::get('/post/{slug}', [BlogController::class, 'show'])->name('post');
    Route::get('/category/{slug}', [BlogController::class, 'category'])->name('category');
    Route::get('/tag/{slug}', [BlogController::class, 'tag'])->name('tag');
    Route::get('/search', [BlogController::class, 'search'])->name('search');
});

Route::get('/sitemap.xml', [BlogController::class, 'sitemap'])->name('sitemap');
Route::get('/feed.xml', [BlogController::class, 'feed'])->name('feed');
