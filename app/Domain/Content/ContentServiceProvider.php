<?php

namespace App\Domain\Content;

use App\Domain\Content\Application\Services\NavigationService;
use App\Domain\Content\Application\Services\NavigationServiceContract;
use App\Domain\Content\Pages\PagesServiceProvider;
use App\Domain\Content\Posts\PostsServiceProvider;
use Illuminate\Support\ServiceProvider;

class ContentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Register sub-domain service providers
        $this->app->register(PostsServiceProvider::class);
        $this->app->register(PagesServiceProvider::class);

        // Register Navigation Service
        $this->app->bind(NavigationServiceContract::class, NavigationService::class);
    }

    public function boot(): void
    {
        // Main content domain boot logic if needed
    }
}
