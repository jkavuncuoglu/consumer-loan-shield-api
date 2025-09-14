<?php

use App\Domain\CallToAction\Http\Controllers\Api\CtaTrackingController;
use App\Domain\Users\Presentation\Http\Controllers\Api\TokenController;
use App\Http\Controllers\Api\SecurityController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Domain\Content\Presentation\Http\Controllers\Api\PostsController as ApiPostsController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public security config for CAPTCHA (no auth)
Route::get('/security/captcha-config', [SecurityController::class, 'captchaConfig'])->name('api.security.captcha');

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});


// API tokens management for users (Sanctum + permission)
Route::prefix('tokens')->middleware(['web','auth'])->group(function () {
    Route::get('/', [TokenController::class, 'index'])->middleware('permission:api-tokens.view')->name('api.tokens.index');
    Route::get('/abilities', [TokenController::class, 'abilities'])->middleware('permission:api-tokens.create')->name('api.tokens.abilities');
    Route::post('/', [TokenController::class, 'store'])->middleware('permission:api-tokens.create')->name('api.tokens.store');
    Route::delete('{tokenId}', [TokenController::class, 'destroy'])->middleware('permission:api-tokens.delete')->name('api.tokens.destroy');
});

// CTA tracking (public; uses settings to allow/deny)
Route::post('/ctas/{ctaId}/impression', [CtaTrackingController::class, 'impression']);
Route::post('/ctas/{ctaId}/click', [CtaTrackingController::class, 'click']);


// Posts management API
Route::middleware(['auth:sanctum', 'permission:manage-content'])->group(function () {
    Route::post('posts', [ApiPostsController::class, 'store'])->name('api.posts.store');
    Route::match(['put', 'patch'], 'posts/{post}', [ApiPostsController::class, 'update'])->name('api.posts.update');
    Route::delete('posts/{post}', [ApiPostsController::class, 'destroy'])->name('api.posts.destroy');
});
