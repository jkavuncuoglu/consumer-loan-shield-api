<?php

namespace App\Domain\Content\Posts;

use App\Domain\Content\Posts\Application\Services\PostService;
use App\Domain\Content\Posts\Application\Services\PostServiceContract;
use Illuminate\Support\ServiceProvider;

class PostsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PostServiceContract::class, PostService::class);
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
