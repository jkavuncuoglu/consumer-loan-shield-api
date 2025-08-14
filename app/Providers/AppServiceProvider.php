<?php

namespace App\Providers;

use App\Domains\Users\UserService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(UserService::class, function () {
            return new UserService();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Load domain-specific migrations for Users domain
        $this->loadMigrationsFrom(app_path('Domains/Users/Database/migrations'));
        // Load domain-specific migrations for Loans domain
        $this->loadMigrationsFrom(app_path('Domains/Loans/Database/migrations'));
        // Load domain-specific migrations for Garage domain
        $this->loadMigrationsFrom(app_path('Domains/Garage/Database/migrations'));
        // Load domain-specific migrations for Billing domain
        $this->loadMigrationsFrom(app_path('Domains/Billing/Database/migrations'));
        // Load domain-specific migrations for Cars domain
        $this->loadMigrationsFrom(app_path('Domains/Cars/Database/migrations'));
    }
}
