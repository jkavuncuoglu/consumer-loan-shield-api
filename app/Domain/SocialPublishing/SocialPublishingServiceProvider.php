<?php

namespace App\Domain\SocialPublishing;

use Illuminate\Support\ServiceProvider;

class SocialPublishingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Register domain services, repositories, and use cases here
    }

    public function boot(): void
    {
        // Load migrations
        $this->loadMigrationsFrom(__DIR__ . '/Infrastructure/Migrations');

        // Load routes if they exist
        if (file_exists(__DIR__ . '/Presentation/Http/routes.php')) {
            $this->loadRoutesFrom(__DIR__ . '/Presentation/Http/routes.php');
        }

        // Register console commands if any
        if ($this->app->runningInConsole()) {
            // Register console commands here when needed
        }
    }
}
