<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Domains\Billing\Http\Controllers\StripeWebhookController;
use App\Http\Middleware\VerifyCsrfToken as VerifyCsrfTokenMiddleware;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

// Application area accessible to subscriber|admin
Route::prefix('app')->middleware(['auth', 'permission:subscription-view'])->group(function () {
    Route::get('/', function () {
        return Inertia::render('application/Dashboard');
    })->name('app.dashboard');
});

Route::get('/faq', function () {
    return Inertia::render('website/Faq');
})->name('faq');

// Blog routes moved to routes/web/content.php

Route::get('/analyze', function () {
    return Inertia::render('website/Analyze');
})->name('blog');

Route::get('/pricing', function () {
    return Inertia::render('website/Pricing');
})->name('pricing');

// Comment Guidelines static page
Route::get('/comment-guidelines', function () {
    return Inertia::render('website/CommentGuidelines', [
        'snippet' => "Be respectful, stay on topic, avoid profanity or hate speech, and don’t post links or ads. We moderate for safety and quality.",
    ]);
})->name('comment-guidelines');

Route::get('/about-us', function () {
    return Inertia::render('website/AboutUs');
})->name('about');

Route::get('/contact-us', function () {
    return Inertia::render('website/Contact');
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

Route::get('/legal-disclaimer', function () {
    return Inertia::render('legal/Disclaimer');
})->name('legal-disclaimer');

Route::get('dashboard', function () {
    return Inertia::render('application/Dashboard');
})->middleware(['auth', 'verified', 'permission:view-dashboard'])->name('dashboard');

// Sitemap
Route::get('/sitemap.xml', [\App\Http\Controllers\SitemapController::class, 'index'])->name('sitemap');

// Stripe webhook endpoint (handled by Cashier)
Route::post('stripe/webhook', [StripeWebhookController::class, 'handleWebhook'])->name('cashier.webhook');

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
require __DIR__.'/loans.php';
require __DIR__.'/car_value.php';
require __DIR__.'/garage.php';

require __DIR__.'/web/content.php';
require __DIR__.'/admin.php';
