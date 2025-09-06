<?php

namespace App\Providers;

use App\Domains\Users\UserService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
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
        $appUrl = config('app.url');

        if ($appUrl) {
            URL::forceRootUrl($appUrl);

            $scheme = parse_url($appUrl, PHP_URL_SCHEME) ?: 'http';

            // Only force HTTPS in production/staging or when explicitly enabled via FORCE_HTTPS
            if ($scheme === 'https') {
                $shouldForceHttps = app()->environment(['production', 'staging']) || filter_var(env('FORCE_HTTPS', false), FILTER_VALIDATE_BOOLEAN);
                if ($shouldForceHttps) {
                    URL::forceScheme('https');
                }
            }
        }

        // Grant all abilities to admin and superadmin
        Gate::before(function ($user, $ability) {
            if (method_exists($user, 'hasRole') && ($user->hasRole('superadmin'))) {
                return true;
            }

            return null;
        });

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
        // Load domain-specific migrations for Content domain
        $this->loadMigrationsFrom(app_path('Domains/Content/Database/migrations'));
    }
}
