<?php

namespace App\Domain\Privacy;

use Illuminate\Support\ServiceProvider;
use App\Domain\Privacy\Application\Services\PrivacyService;
use App\Domain\Privacy\Application\Services\PrivacyServiceContract;

class PrivacyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PrivacyServiceContract::class, PrivacyService::class);
    }

    public function boot(): void
    {
        // Load routes if they exist
        if (file_exists(base_path('routes/privacy.php'))) {
            $this->loadRoutesFrom(base_path('routes/privacy.php'));
        }

        // Load migrations
        $this->loadMigrationsFrom(__DIR__ . '/Infrastructure/Migrations');

        // Publish privacy policy templates
        $this->publishes([
            __DIR__ . '/resources/views' => resource_path('views/privacy'),
        ], 'privacy-views');
    }
}
