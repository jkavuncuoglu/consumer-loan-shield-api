<?php

namespace App\Domain\Loans;

use Illuminate\Support\ServiceProvider;
use App\Domain\Loans\Domain\Services\AmortizationCalculator;
use App\Domain\Loans\Domain\Services\DepreciationAnalyzer;
use App\Domain\Loans\Application\UseCases\AnalyzeLoanUseCase;

class LoansServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Register domain services
        $this->app->singleton(AmortizationCalculator::class);
        $this->app->singleton(DepreciationAnalyzer::class);

        // Register use cases
        $this->app->bind(AnalyzeLoanUseCase::class);
    }

    public function boot(): void
    {
        // Load migrations
        $this->loadMigrationsFrom(__DIR__ . '/Infrastructure/Migrations');

        // Load routes
        $this->loadRoutesFrom(__DIR__ . '/Presentation/Http/routes.php');
    }
}