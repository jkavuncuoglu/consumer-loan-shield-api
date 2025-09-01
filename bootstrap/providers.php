<?php

return [
    App\Providers\AppServiceProvider::class,
    App\Providers\HorizonServiceProvider::class,
    // Domain Service Providers
    \App\Domains\Billing\BillingServiceProvider::class,
    \App\Domains\Content\PostServiceProvider::class,
];
