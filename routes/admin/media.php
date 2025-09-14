<?php

use App\Domain\Media\Presentation\Http\Controllers\Admin\MediaController;
use App\Domain\Media\Presentation\Http\Controllers\Admin\ImageUploadController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/media')
    ->name('admin.media.')
    ->middleware(['auth', 'permission:manage-media'])
    ->group(function () {
        Route::get('/', [MediaController::class, 'index'])->name('index');
        Route::post('/', [MediaController::class, 'store'])->name('store');
        Route::get('/{media}', [MediaController::class, 'show'])->name('show');
        Route::put('/{media}', [MediaController::class, 'update'])->name('update');
        Route::delete('/{media}', [MediaController::class, 'destroy'])->name('destroy');

        // Bulk operations
        Route::post('/bulk-delete', [MediaController::class, 'bulkDelete'])->name('bulk-delete');
        Route::post('/bulk-move', [MediaController::class, 'bulkMove'])->name('bulk-move');

        // Folder management
        Route::post('/folders', [MediaController::class, 'createFolder'])->name('folders.create');

        // Search and utilities
        Route::get('/search', [MediaController::class, 'search'])->name('search');
        Route::post('/{media}/optimize', [MediaController::class, 'optimize'])->name('optimize');
        Route::post('/{media}/thumbnail', [MediaController::class, 'generateThumbnail'])->name('thumbnail');

        // Legacy upload endpoint
        Route::post('/upload', [ImageUploadController::class, 'store'])->name('upload');
    });