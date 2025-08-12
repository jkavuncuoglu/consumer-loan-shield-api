<?php

use App\Domains\Users\Http\Controllers\Settings\PasswordController;
use App\Domains\Users\Http\Controllers\Settings\ProfileController;
use App\Domains\Users\Http\Controllers\Settings\TwoFactorController;
use App\Domains\Users\Http\Controllers\Settings\SubscriptionController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware('auth')->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/password', [PasswordController::class, 'edit'])->name('password.edit');

    Route::put('settings/password', [PasswordController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('password.update');

    // Two-Factor Authentication settings
    Route::get('settings/two-factor', [TwoFactorController::class, 'edit'])->name('two-factor.edit');
    Route::post('settings/two-factor/enable', [TwoFactorController::class, 'enable'])
        ->middleware('throttle:6,1')
        ->name('two-factor.enable');
    Route::delete('settings/two-factor', [TwoFactorController::class, 'disable'])
        ->middleware('throttle:6,1')
        ->name('two-factor.disable');
    Route::post('settings/two-factor/recovery-codes', [TwoFactorController::class, 'regenerateRecoveryCodes'])
        ->middleware('throttle:6,1')
        ->name('two-factor.recovery');

    Route::get('settings/appearance', function () {
        return Inertia::render('settings/Appearance');
    })->name('appearance');

    // Subscription settings
    Route::get('settings/subscription', [SubscriptionController::class, 'edit'])->name('subscription.edit');
    Route::put('settings/subscription', [SubscriptionController::class, 'update'])->name('subscription.update');
    Route::post('settings/subscription/checkout', [SubscriptionController::class, 'checkout'])->name('subscription.checkout');
    Route::get('billing/portal', [SubscriptionController::class, 'portal'])->name('subscription.portal');
});
