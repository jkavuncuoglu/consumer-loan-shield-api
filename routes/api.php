<?php

use App\Http\Controllers\Api\CarController;
use App\Http\Controllers\Api\LoanController;
use App\Http\Controllers\Api\CarValueController;
use App\Http\Controllers\Api\ServiceRecallController;
use App\Http\Controllers\Api\SecurityController;
use App\Domains\CallToAction\Http\Controllers\Api\CtaTrackingController;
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
        'cancel_url'  => config('app.frontend_url') . '/payment-cancelled',
    ]);
});

Route::middleware('auth:sanctum')->get('/checkout/success', function (Request $request) {
    $sessionId = $request->query('session_id');
    $stripe = new \Stripe\StripeClient(config('cashier.secret'));
    $session = $stripe->checkout->sessions->retrieve($sessionId);

    return ['status' => $session->payment_status];
});

// Protected API routes
Route::middleware(['auth:sanctum', 'permission:subscription-view'])->group(function () {
    // Car routes
    Route::apiResource('cars', CarController::class);

    // Loan routes
    Route::apiResource('loans', LoanController::class);
    Route::get('loans/{id}/underwater', [LoanController::class, 'checkUnderwater']);
    Route::get('loans/{id}/payoff', [LoanController::class, 'calculatePayoff']);

    // Car Value routes
    Route::apiResource('car-values', CarValueController::class);
    Route::post('car-values/{id}/estimate', [CarValueController::class, 'estimateFutureValue']);
    Route::get('car-values/{id}/history', [CarValueController::class, 'getValueHistory']);

    // Service Recall routes
    Route::apiResource('service-recalls', ServiceRecallController::class);
    Route::put('service-recalls/{id}/resolve', [ServiceRecallController::class, 'markAsResolved']);
    Route::get('service-recalls/unresolved', [ServiceRecallController::class, 'getUnresolved']);
    Route::get('service-recalls/by-severity', [ServiceRecallController::class, 'getBySeverity']);
});

// CTA tracking (public; uses settings to allow/deny)
Route::post('/ctas/{ctaId}/impression', [CtaTrackingController::class, 'impression']);
Route::post('/ctas/{ctaId}/click', [CtaTrackingController::class, 'click']);
