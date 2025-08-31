<?php

use App\Domains\Billing\Http\Controllers\StripeWebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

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

Route::get('/analyze/car_loan', function () {
    return Inertia::render('website/Analyze');
})->name('analyze');

Route::get('/analyze/housing_loan', function () {
    return Inertia::render('website/AnalyzeHousingLoan');
})->name('analyze.housing');

Route::get('/analyze/personal_loan', function () {
    return Inertia::render('website/AnalyzePersonalLoan');
})->name('analyze.personal');

// Redirect old path to the new one (permanent)
Route::redirect('/analyze', '/analyze/car_loan', 301);

Route::get('/pricing', function () {
    return Inertia::render('website/Pricing');
})->name('pricing');

Route::get('/subscribe', function () {
    return Inertia::render('Subscribe');
})->name('subscribe');

// Coming Soon static page
Route::view('/coming-soon', 'coming-soon')->name('coming-soon');

// Comment Guidelines static page
Route::get('/comment-guidelines', function () {
    return Inertia::render('website/CommentGuidelines', [
        'snippet' => 'Be respectful, stay on topic, avoid profanity or hate speech, and don’t post links or ads. We moderate for safety and quality.',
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
        'captcha_token' => ['nullable', 'string'],
        'ts' => ['nullable'],
    ]);

    // Anti-bot checks
    $settings = app(\App\Support\Security\CaptchaSettingsRepository::class)->getAll();
    // Honeypot
    if (!empty($settings['honeypot_enabled'])) {
        $hpField = (string)($settings['honeypot_field'] ?? 'company');
        if ($hpField && trim((string)$request->input($hpField, '')) !== '') {
            return response()->json(['message' => 'Spam detected (honeypot)'], 422);
        }
    }
    // Min submit time
    $minSec = (int)($settings['min_submit_seconds'] ?? 0);
    if ($minSec > 0) {
        $ts = (int)($validated['ts'] ?? 0);
        $nowMs = (int) floor(microtime(true) * 1000);
        if ($ts > 0 && ($nowMs - $ts) < ($minSec * 1000)) {
            return response()->json(['message' => 'Form submitted too quickly'], 422);
        }
    }
    // CAPTCHA verify
    if (!empty($settings['enabled'])) {
        $action = (string)($settings['actions']['contact'] ?? 'contact');
        $ver = app(\App\Support\Security\CaptchaVerifier::class)->verify((string)($validated['captcha_token'] ?? ''), $action, $settings);
        if (!($ver['ok'] ?? false)) {
            return response()->json(['message' => 'CAPTCHA verification failed'], 422);
        }
    }

    // TODO: Dispatch a job/send an email/store the message as needed.
    return response()->json(['status' => 'ok']);
})->middleware('throttle:5,1')->name('contact.submit');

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
