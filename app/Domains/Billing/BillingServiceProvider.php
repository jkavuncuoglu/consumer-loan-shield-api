<?php

namespace App\Domains\Billing;

use Illuminate\Support\ServiceProvider;
use Laravel\Cashier\Cashier;

class BillingServiceProvider extends ServiceProvider
{
    public function register()
    {
    }

    public function boot(): void
    {
        Cashier::calculateTaxes();
    }
}
