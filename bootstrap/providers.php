<?php

return [
    App\Providers\AppServiceProvider::class,
    App\Providers\HorizonServiceProvider::class,
    // Domain Service Providers
    \App\Domain\Billing\BillingServiceProvider::class,
    \App\Domain\Content\PostServiceProvider::class,
];
