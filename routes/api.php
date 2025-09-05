<?php

use App\Domains\CallToAction\Http\Controllers\Api\CtaTrackingController;
use App\Domains\Cars\Http\Controllers\Api\VehicleCatalogController;
use App\Http\Controllers\Api\CarController;
use App\Http\Controllers\Api\CarValueController;
use App\Http\Controllers\Api\LoanController;
use App\Http\Controllers\Api\SecurityController;
use App\Http\Controllers\Api\ServiceRecallController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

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

Route::middleware('auth:sanctum')->post('/checkout', function (Request $request) {
    $priceId = 'price_123456789'; // Stripe Price ID

    return $request->user()->checkout($priceId, [
        'success_url' => config('app.frontend_url') . '/payment-success?session_id={CHECKOUT_SESSION_ID}',
        'cancel_url' => config('app.frontend_url') . '/payment-cancelled',
    ]);
});

Route::middleware('auth:sanctum')->get('/checkout/success', function (Request $request) {
    $sessionId = $request->query('session_id');
    $stripe = new \Stripe\StripeClient(config('cashier.secret'));
    $session = $stripe->checkout->sessions->retrieve($sessionId);

    return ['status' => $session->payment_status];
});

// Protected API routes (conditionally registered to avoid reflection errors when optional controllers are absent)
if (class_exists(CarController::class) || class_exists(LoanController::class) || class_exists(CarValueController::class) || class_exists(ServiceRecallController::class)) {
    Route::middleware(['auth:sanctum', 'permission:subscription-view'])->group(function () {
        // Car routes
        if (class_exists(CarController::class)) {
            Route::apiResource('cars', CarController::class);
        }

        // Loan routes
        if (class_exists(LoanController::class)) {
            Route::apiResource('loans', LoanController::class);
            Route::get('loans/{id}/underwater', [LoanController::class, 'checkUnderwater']);
            Route::get('loans/{id}/payoff', [LoanController::class, 'calculatePayoff']);
        }

        // Car Value routes
        if (class_exists(CarValueController::class)) {
            Route::apiResource('car-values', CarValueController::class);
            Route::post('car-values/{id}/estimate', [CarValueController::class, 'estimateFutureValue']);
            Route::get('car-values/{id}/history', [CarValueController::class, 'getValueHistory']);
        }

        // Service Recall routes
        if (class_exists(ServiceRecallController::class)) {
            Route::apiResource('service-recalls', ServiceRecallController::class);
            Route::put('service-recalls/{id}/resolve', [ServiceRecallController::class, 'markAsResolved']);
            Route::get('service-recalls/unresolved', [ServiceRecallController::class, 'getUnresolved']);
            Route::get('service-recalls/by-severity', [ServiceRecallController::class, 'getBySeverity']);
        }
    });
}

// API tokens management for users (Sanctum + permission)
Route::prefix('tokens')->middleware(['web','auth'])->group(function () {
    Route::get('/', [\App\Domains\Users\Http\Controllers\Api\TokenController::class, 'index'])->middleware('permission:api-tokens.view')->name('api.tokens.index');
    Route::get('/abilities', [\App\Domains\Users\Http\Controllers\Api\TokenController::class, 'abilities'])->middleware('permission:api-tokens.create')->name('api.tokens.abilities');
    Route::post('/', [\App\Domains\Users\Http\Controllers\Api\TokenController::class, 'store'])->middleware('permission:api-tokens.create')->name('api.tokens.store');
    Route::delete('{tokenId}', [\App\Domains\Users\Http\Controllers\Api\TokenController::class, 'destroy'])->middleware('permission:api-tokens.delete')->name('api.tokens.destroy');
});

// Vehicles catalog (public)
Route::get('/vehicles', [VehicleCatalogController::class, 'index'])->name('api.vehicles.index');
Route::get('/vehicles/makes', [VehicleCatalogController::class, 'makes'])->name('api.vehicles.makes');
Route::get('/vehicles/makes/{make}/models', [VehicleCatalogController::class, 'models'])->name('api.vehicles.models');
Route::get('/vehicles/models/{model}/trims', [VehicleCatalogController::class, 'trims'])->name('api.vehicles.models.trims');
Route::get('/vehicles/trims/{trim}', [VehicleCatalogController::class, 'carValueSnapshot'])->name('api.vehicles.trims');

// CTA tracking (public; uses settings to allow/deny)
Route::post('/ctas/{ctaId}/impression', [CtaTrackingController::class, 'impression']);
Route::post('/ctas/{ctaId}/click', [CtaTrackingController::class, 'click']);
