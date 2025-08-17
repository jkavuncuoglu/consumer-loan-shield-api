<?php

use App\Domains\Media\Http\Controllers\Admin\MediaController;
use App\Domains\Media\Http\Controllers\Admin\ImageUploadController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/media')
    ->name('admin.media.')
    ->middleware(['auth', 'role:admin|superadmin|editor'])
    ->group(function () {
        Route::get('/', [MediaController::class, 'index'])->name('index');
        Route::post('/', [MediaController::class, 'store'])->name('store');

        // JSON list for pickers and import by URL
        Route::get('/json', [MediaController::class, 'list'])->name('list');
        Route::post('/import', [MediaController::class, 'import'])->name('import');

        Route::get('/{media}', [MediaController::class, 'show'])->name('show');
        Route::patch('/{media}', [MediaController::class, 'update'])->name('update');
        Route::post('/{media}/rename', [MediaController::class, 'rename'])->name('rename');
        Route::post('/{media}/optimize', [MediaController::class, 'optimize'])->name('optimize');
        Route::delete('/{media}', [MediaController::class, 'destroy'])->name('destroy');

        // JSON upload for editors
        Route::post('/upload', [ImageUploadController::class, 'store'])->name('upload');
    });
