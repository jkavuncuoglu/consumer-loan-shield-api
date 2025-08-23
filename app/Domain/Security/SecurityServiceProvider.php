<?php

namespace App\Domain\Security;

use Illuminate\Support\ServiceProvider;

class SecurityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            \App\Domain\Security\Domain\Repositories\CaptchaSettingsRepository::class,
            \App\Domain\Security\Infrastructure\Repositories\DbCaptchaSettingsRepository::class,
        );

        $this->app->bind(
            \App\Domain\Security\Domain\Services\CaptchaVerifier::class,
            \App\Domain\Security\Infrastructure\Services\HttpCaptchaVerifier::class,
        );
    }

    public function boot(): void
    {
        // Cross-cutting domain: no routes or migrations to load here
    }
}
