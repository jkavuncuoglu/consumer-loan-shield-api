<?php

namespace App\Domains\Billing\Http\Controllers;

use App\Domains\Users\Enums\SubscriptionTier;
use App\Domains\Users\Models\User;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Laravel\Cashier\Http\Controllers\WebhookController as CashierWebhookController;

class StripeWebhookController extends CashierWebhookController
{
    protected function handleCustomerSubscriptionCreated(array $payload): \Symfony\Component\HttpFoundation\Response
    {
        // First let Cashier persist the subscription and items locally
        parent::handleCustomerSubscriptionCreated($payload);

        // Then sync our custom user tier field
        return $this->syncUserTierFromSubscription($payload);
    }

    protected function handleCustomerSubscriptionUpdated(array $payload): \Symfony\Component\HttpFoundation\Response
    {
        parent::handleCustomerSubscriptionUpdated($payload);

        return $this->syncUserTierFromSubscription($payload);
    }

    protected function handleCustomerSubscriptionDeleted(array $payload): \Symfony\Component\HttpFoundation\Response
    {
        parent::handleCustomerSubscriptionDeleted($payload);

        return $this->downgradeToFree($payload);
    }

    // Checkout completed (first-time subscription success via Checkout)
    protected function handleCheckoutSessionCompleted(array $payload): \Symfony\Component\HttpFoundation\Response
    {
        // Optionally link the session to the user or log it
        return $this->successMethod();
    }

    // Monthly billing flow: invoices and payments
    protected function handleInvoiceFinalized(array $payload): \Symfony\Component\HttpFoundation\Response
    {
        // Optional: react when an invoice is finalized (before payment)
        return $this->successMethod();
    }

    protected function handleInvoicePaymentSucceeded(array $payload): \Symfony\Component\HttpFoundation\Response
    {
        $invoice = $payload['data']['object'] ?? [];
        $customerId = $invoice['customer'] ?? null;

        // Cashier will sync invoices into the database. If you want additional
        // app-level records (e.g., for a UI list), persist them here.
        if ($customerId) {
            $user = User::query()->where('stripe_id', $customerId)->first();
            if ($user) {
                // Store or upsert invoice details for quick access in your UI
                // Create a table like `billing_invoices` with columns you need:
                // user_id, stripe_invoice_id, hosted_invoice_url, invoice_pdf, total, currency, status, created_at
                DB::table('billing_invoices')->updateOrInsert(
                    ['stripe_invoice_id' => $invoice['id']],
                    [
                        'user_id'            => $user->id,
                        'hosted_invoice_url' => $invoice['hosted_invoice_url'] ?? null,
                        'invoice_pdf'        => $invoice['invoice_pdf'] ?? null,
                        'status'             => $invoice['status'] ?? null,
                        'total'              => $invoice['total'] ?? 0,
                        'currency'           => $invoice['currency'] ?? 'usd',
                        'created_at'         => now(),
                        'updated_at'         => now(),
                    ]
                );
            }
        }

        return $this->successMethod();
    }

    protected function handleInvoicePaymentFailed(array $payload): \Symfony\Component\HttpFoundation\Response
    {
        // Optional: notify the user, flag the account, etc.
        return $this->successMethod();
    }



    private function syncUserTierFromSubscription(array $payload): \Symfony\Component\HttpFoundation\Response
    {
        $object = $payload['data']['object'] ?? [];
        $customerId = $object['customer'] ?? null;
        if (!$customerId) {
            return $this->successMethod();
        }

        $user = User::query()->where('stripe_id', $customerId)->first();
        if (!$user) {
            return $this->successMethod();
        }

        $status = $object['status'] ?? null; // trialing, active, past_due, canceled, etc.
        $items = $object['items']['data'] ?? [];
        $priceId = null;
        if (!empty($items)) {
            $first = $items[0];
            $priceId = $first['price']['id'] ?? null;
        }

        $planConfig = (array) config('subscriptions.plans');
        $tierKey = null;
        foreach ($planConfig as $key => $plan) {
            if (!empty($plan['stripe_price_id']) && $plan['stripe_price_id'] === $priceId) {
                $tierKey = $key;
                break;
            }
        }

        if (in_array($status, ['active', 'trialing'], true) && $tierKey) {
            $user->forceFill(['subscription_tier' => $tierKey])->save();
        } elseif (in_array($status, ['canceled', 'unpaid', 'incomplete_expired'], true)) {
            $user->forceFill(['subscription_tier' => SubscriptionTier::Free->value])->save();
        }

        return $this->successMethod();
    }

    private function downgradeToFree(array $payload): \Symfony\Component\HttpFoundation\Response
    {
        $object = $payload['data']['object'] ?? [];
        $customerId = $object['customer'] ?? null;
        if ($customerId) {
            $user = User::query()->where('stripe_id', $customerId)->first();
            if ($user) {
                $user->forceFill(['subscription_tier' => SubscriptionTier::Free->value])->save();
            }
        }
        return $this->successMethod();
    }
}
