<?php

namespace App\Domains\Billing\Http\Controllers;

use App\Domains\Users\Enums\SubscriptionTier;
use App\Domains\Users\Models\User;
use Illuminate\Http\Response;
use Laravel\Cashier\Http\Controllers\WebhookController as CashierWebhookController;

class StripeWebhookController extends CashierWebhookController
{
    protected function handleCustomerSubscriptionCreated(array $payload)
    {
        return $this->syncUserTierFromSubscription($payload);
    }

    protected function handleCustomerSubscriptionUpdated(array $payload)
    {
        return $this->syncUserTierFromSubscription($payload);
    }

    protected function handleCustomerSubscriptionDeleted(array $payload)
    {
        return $this->downgradeToFree($payload);
    }

    private function syncUserTierFromSubscription(array $payload): Response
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

    private function downgradeToFree(array $payload): Response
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
