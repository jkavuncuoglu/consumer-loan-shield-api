<?php

namespace App\Domains\Users\Http\Controllers\Settings;

use App\Domains\Users\Enums\SubscriptionTier;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SubscriptionController extends Controller
{
    public function edit(Request $request): Response
    {
        $user = $request->user();

        $plans = config('subscriptions.plans');

        $tiers = collect($plans)
            ->map(function (array $plan, string $key) {
                return [
                    'key' => $key,
                    'label' => $plan['name'] ?? ucfirst($key),
                    'capacity' => $plan['saved_cars_limit'] ?? null,
                    'analyses_per_month' => $plan['loan_analyses_per_month'] ?? null,
                    'price_monthly' => $plan['price_monthly'] ?? 0,
                    'features' => $plan['features'] ?? [],
                ];
            })
            ->values();

        $raw = $user->getAttribute('subscription_tier');
        if ($raw instanceof SubscriptionTier) {
            $current = $raw->value;
        } elseif (is_string($raw)) {
            $current = $raw;
        } else {
            $current = SubscriptionTier::Free->value;
        }
        // Backward-compatibility mapping from old 'enterprise' to new 'business'
        if ($current === 'enterprise') {
            $current = SubscriptionTier::Business->value;
        }
        if (!array_key_exists($current, $plans)) {
            $current = SubscriptionTier::Free->value;
        }

        // Gather invoices through Cashier
        $invoiceData = collect();
        if (method_exists($user, 'invoices') && $user->hasStripeId()) {
            $invoiceData = $user->invoices()
                ->map(function ($invoice) {
                    /** @var \Laravel\Cashier\Invoice $invoice */
                    $si = $invoice->asStripeInvoice();

                    return [
                        'id' => $si->id,
                        'number' => $si->number,
                        'date' => optional($invoice->date())->toDateString(),
                        'total' => $invoice->total(),
                        'status' => $si->status,
                        'hosted_invoice_url' => $si->hosted_invoice_url,
                        'invoice_pdf' => $si->invoice_pdf,
                    ];
                })
                ->values();
        }

        return Inertia::render('application/settings/Subscription', [
            'current_tier' => $current,
            'tiers' => $tiers,
            'has_stripe' => method_exists($user, 'hasStripeId') ? $user->hasStripeId() : false,
            'invoices' => $invoiceData,
            'checkout_success' => $request->query('checkout') === 'success',
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $planKeys = array_keys((array) config('subscriptions.plans'));

        $validated = $request->validate([
            'tier' => ['required', Rule::in($planKeys)],
        ]);

        $user = Auth::user();
        $user->forceFill([
            'subscription_tier' => $validated['tier'],
        ])->save();

        return to_route('subscription.edit')->with('status', 'subscription-updated');
    }

    public function checkout(Request $request)
    {
        $user = $request->user();
        $plans = (array) config('subscriptions.plans');
        $planKeys = array_keys($plans);

        $validated = $request->validate([
            'tier' => ['required', Rule::in($planKeys)],
        ]);

        $tier = $validated['tier'];
        if ($tier === SubscriptionTier::Free->value) {
            // No payment needed; update and return next URL as JSON for consistency
            $user->forceFill(['subscription_tier' => $tier])->save();

            return response()->json(['url' => route('subscription.edit')]);
        }

        $priceId = $plans[$tier]['stripe_price_id'] ?? null;
        if (!$priceId) {
            return response()->json(['message' => 'Stripe price is not configured for the selected plan.'], 422);
        }

        $successUrl = route('subscription.edit') . '?checkout=success';
        $cancelUrl = route('subscription.edit') . '?checkout=cancel';

        try {
            $checkout = $user
                ->newSubscription('default', $priceId)
                ->withMetadata(['user_id' => $user->id, 'tier' => $tier])
                ->checkout([
                    'success_url' => $successUrl,
                    'cancel_url' => $cancelUrl,
                ]);

            // Return JSON URL for Stripe Checkout (handled client-side)
            return response()->json(['url' => $checkout->url]);
        } catch (\Throwable $e) {
            dd($e->getCode(), $e->getMessage(), $e->getTraceAsString());
            report($e);

            return response()->json(['message' => 'Unable to start Stripe checkout. Please try again.'], 500);
        }
    }

    public function portal(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (method_exists($user, 'hasStripeId') && !$user->hasStripeId()) {
            return to_route('subscription.edit')->with('error', 'No billing account found. Start a subscription first.');
        }

        return $user->redirectToBillingPortal(route('subscription.edit'));
    }
}
