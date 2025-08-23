<?php

namespace App\Domains\Users\Enums;

enum SubscriptionTier: string
{
    case Free = 'free';
    case Basic = 'basic';
    case Pro = 'pro';
    case Business = 'business';

    /**
     * Saved cars capacity for the user's garage.
     * Uses config/subscriptions.php constants. Unlimited -> PHP_INT_MAX for enforcement logic.
     */
    public function garageCapacity(): int
    {
        $limit = $this->savedCarsLimit();

        return $limit === null ? PHP_INT_MAX : $limit;
    }

    public function savedCarsLimit(): ?int
    {
        $plan = config('subscriptions.plans.' . $this->value);

        return $plan['saved_cars_limit'] ?? null;
    }

    public function analysesPerMonth(): ?int
    {
        $plan = config('subscriptions.plans.' . $this->value);

        return $plan['loan_analyses_per_month'] ?? null;
    }

    public function monthlyPrice(): float
    {
        $plan = config('subscriptions.plans.' . $this->value);

        return (float) ($plan['price_monthly'] ?? 0.0);
    }

    public function features(): array
    {
        $plan = config('subscriptions.plans.' . $this->value);

        return $plan['features'] ?? [];
    }
}
