<?php

namespace App\Domain\Cars;

use Illuminate\Support\ServiceProvider;
use App\Domain\Cars\Domain\Repositories\CarValueProviderRepository;
use App\Domain\Cars\Infrastructure\Repositories\ExternalCarValueProviderRepository;
use App\Domain\Cars\Domain\Services\DepreciationCalculator;
use App\Domain\Cars\Application\UseCases\EstimateCarValueUseCase;

class CarsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Bind interfaces to implementations
        $this->app->bind(
            CarValueProviderRepository::class,
            ExternalCarValueProviderRepository::class
        );

        // Register domain services
        $this->app->singleton(DepreciationCalculator::class);

        // Register use cases
        $this->app->bind(EstimateCarValueUseCase::class);
    }

    public function boot(): void
    {
        // Load migrations
        $this->loadMigrationsFrom(__DIR__ . '/Infrastructure/Migrations');

        // Load routes
        $this->loadRoutesFrom(__DIR__ . '/Presentation/Http/routes.php');

        // Load commands if any
        if ($this->app->runningInConsole()) {
            // Register console commands here when needed
        }
    }
}