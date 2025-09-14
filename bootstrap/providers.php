<?php

use App\Domain\Content\ContentServiceProvider;
use App\Domain\Security\SecurityServiceProvider;
use App\Domain\Users\UsersServiceProvider;

return [
    App\Providers\AppServiceProvider::class,
    App\Providers\HorizonServiceProvider::class,

    // Domain Service Providers
    UsersServiceProvider::class,
    SecurityServiceProvider::class,
    ContentServiceProvider::class,
];
