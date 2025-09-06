<?php

use App\Domain\Users\Presentation\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Domain\Users\Presentation\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Domain\Users\Presentation\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Domain\Users\Presentation\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Domain\Users\Presentation\Http\Controllers\Auth\InviteVerificationController;
use App\Domain\Users\Presentation\Http\Controllers\Auth\NewPasswordController;
use App\Domain\Users\Presentation\Http\Controllers\Auth\PasswordResetLinkController;
use App\Domain\Users\Presentation\Http\Controllers\Auth\RegisteredUserController;
use App\Domain\Users\Presentation\Http\Controllers\Auth\TwoFactorLoginController;
use App\Domain\Users\Presentation\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('register', function () {
        abort(404);
    })
        ->name('register');

    Route::post('register', function () {
        abort(404);
    });

    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    // Two-factor login challenge
    Route::get('two-factor-challenge', [TwoFactorLoginController::class, 'create'])
        ->name('two-factor.login');
    Route::post('two-factor-challenge', [TwoFactorLoginController::class, 'store']);

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::get('verify-email', EmailVerificationPromptController::class)
        ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->name('password.confirm');

    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store'])
        ->middleware('throttle:6,1');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});

// Invite verification without requiring authentication; signed and throttled
Route::get('invite/verify/{id}/{hash}', InviteVerificationController::class)
    ->middleware(['signed', 'throttle:6,1'])
    ->name('invite.verify');
