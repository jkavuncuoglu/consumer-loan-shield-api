<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Domains\Billing\Http\Controllers\StripeWebhookController;
use App\Http\Middleware\VerifyCsrfToken as VerifyCsrfTokenMiddleware;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::get('/faq', function () {
    return Inertia::render('Faq');
})->name('faq');

Route::get('/faqs', function () {
    return Inertia::render('Faq');
})->name('faqs');

Route::get('/blog', function () {
    return Inertia::render('Blog');
})->name('blog');

Route::get('/analyze', function () {
    return Inertia::render('website/Analyze');
})->name('blog');

Route::get('/pricing', function () {
    return Inertia::render('Pricing');
})->name('pricing');

Route::get('/about', function () {
    return Inertia::render('About');
})->name('about');

Route::get('/about-us', function () {
    return Inertia::render('AboutUs');
})->name('about-us');

Route::get('/contact', function () {
    return Inertia::render('Contact');
})->name('contact');

Route::get('/contact-us', function () {
    return Inertia::render('Contact');
})->name('contact-us');

Route::post('/contact', function (Request $request) {
    $validated = $request->validate([
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'max:255'],
        'subject' => ['nullable', 'string', 'max:255'],
        'message' => ['required', 'string', 'max:5000'],
    ]);

    // TODO: Dispatch a job/send an email/store the message as needed.
    return response()->json(['status' => 'ok']);
})->name('contact.submit');


Route::get('/privacy-policy', function () {
    return Inertia::render('legal/PrivacyPolicy');
})->name('privacy-policy');

Route::get('/terms-of-service', function () {
    return Inertia::render('legal/TermsOfService');
})->name('terms-of-service');

Route::get('/ccpa', function () {
    return Inertia::render('legal/Ccpa');
})->name('ccpa');

Route::get('/affiliate-disclosure', function () {
    return Inertia::render('legal/AffiliateDisclosure');
})->name('affiliate-disclosure');

Route::get('dashboard', function () {
    return Inertia::render('application/Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Stripe webhook endpoint (handled by Cashier)
Route::post('stripe/webhook', [StripeWebhookController::class, 'handleWebhook'])->name('cashier.webhook');

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
require __DIR__.'/loans.php';
require __DIR__.'/car_value.php';
require __DIR__.'/garage.php';
