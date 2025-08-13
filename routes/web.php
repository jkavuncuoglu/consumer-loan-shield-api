<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Domains\Billing\Http\Controllers\StripeWebhookController;
use App\Http\Middleware\VerifyCsrfToken as VerifyCsrfTokenMiddleware;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::get('dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Stripe webhook endpoint (handled by Cashier)
Route::post('stripe/webhook', [StripeWebhookController::class, 'handleWebhook'])->name('cashier.webhook');

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
require __DIR__.'/loans.php';
require __DIR__.'/car_value.php';
require __DIR__.'/garage.php';
