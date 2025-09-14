<?php

use App\Domain\Users\Presentation\Http\Controllers\Settings\EmailController;
use App\Domain\Users\Presentation\Http\Controllers\Settings\PasswordController;
use App\Domain\Users\Presentation\Http\Controllers\Settings\ProfileController;
use App\Domain\Users\Presentation\Http\Controllers\Settings\TwoFactorController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware('auth')->group(function () {
    Route::redirect('settings', '/settings/password');

    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::group(['prefix' => 'profile', 'as' => 'profile.'], function () {
        // Two-Factor Authentication settings
        Route::get('/two-factor', [TwoFactorController::class, 'edit'])->name('two-factor.edit');
        Route::post('/two-factor/enable', [TwoFactorController::class, 'enable'])
            ->middleware('throttle:6,1')
            ->name('two-factor.enable');
        Route::delete('/two-factor', [TwoFactorController::class, 'disable'])
            ->middleware('throttle:6,1')
            ->name('two-factor.disable');
        Route::post('/two-factor/recovery-codes', [TwoFactorController::class, 'regenerateRecoveryCodes'])
            ->middleware('throttle:6,1')
            ->name('two-factor.recovery');
    });

    // Email change flow
    Route::post('settings/email/request', [EmailController::class, 'requestChange'])
        ->middleware('throttle:6,1')
        ->name('settings.email.request');
    Route::get('settings/email/verify/{id}/{hash}', [EmailController::class, 'verify'])
        ->middleware(['signed'])
        ->name('settings.email.verify');
    Route::post('settings/email/promote', [EmailController::class, 'promote'])
        ->middleware('throttle:6,1')
        ->name('settings.email.promote');

    Route::get('settings/password', [PasswordController::class, 'edit'])->name('password.edit');

    Route::put('settings/password', [PasswordController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('password.update');

    Route::get('settings/appearance', function () {
        return Inertia::render('settings/Appearance');
    })->name('appearance');
});
