<?php

namespace App\Domain\Users;

use Illuminate\Support\ServiceProvider;

class UsersServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Bind interfaces to implementations
        $this->app->bind(
            \App\Domain\Users\Domain\Repositories\WaitlistRepository::class,
            \App\Domain\Users\Infrastructure\Repositories\EloquentWaitlistRepository::class,
        );
    }

    public function boot(): void
    {
        // Load domain migrations and routes
        $this->loadMigrationsFrom(__DIR__ . '/Infrastructure/Migrations');
        $this->loadRoutesFrom(__DIR__ . '/Presentation/Http/routes.php');
    }
}
