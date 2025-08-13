<?php

return [
    'plans' => [
        'free' => [
            'name' => 'Free Plan',
            'price_monthly' => 0.00,
            'saved_cars_limit' => 2,
            'loan_analyses_per_month' => 5,
            'features' => [
                'Basic loan analysis (interest rate, loan term, monthly payment)',
                'Estimated car value (offline data)',
                'Basic loan health score',
                'No dealer reviews access',
                'No VIN scanning',
            ],
        ],
        'basic' => [
            'name' => 'Basic Plan',
            'price_monthly' => 4.99,
            'saved_cars_limit' => 5,
            'loan_analyses_per_month' => 15,
            'features' => [
                'All Free Plan features',
                'Dealer reviews and ratings',
                'VIN scanning via barcode',
                'Historical depreciation data',
                'Maintenance cost estimates',
            ],
            'stripe_price_id' => env('STRIPE_PRICE_BASIC', 'prod_Sr9m4p9opHSuZq'),
        ],
        'pro' => [
            'name' => 'Pro Plan',
            'price_monthly' => 9.99,
            'saved_cars_limit' => 15,
            'loan_analyses_per_month' => 50,
            'features' => [
                'All Basic Plan features',
                'Real-time KBB value integration',
                'Loan-to-Value risk alerts',
                'Advanced loan health metrics',
                'Unlimited dealer reviews access',
                'Price trend tracking over time',
            ],
            'stripe_price_id' => env('STRIPE_PRICE_PRO'),
        ],
        'business' => [
            'name' => 'Business/Dealer Plan',
            'price_monthly' => 39.99,
            'saved_cars_limit' => null, // Unlimited
            'loan_analyses_per_month' => null, // Unlimited
            'features' => [
                'All Pro Plan features',
                'Bulk VIN scanning',
                'Custom loan risk reports',
                'API access for dealership CRM integration',
                'Priority customer support',
            ],
            'stripe_price_id' => env('STRIPE_PRICE_BUSINESS'),
        ],
    ],
];
