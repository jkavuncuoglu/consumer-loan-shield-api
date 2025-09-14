<?php

namespace App\Domain\Content\Pages;

use App\Domain\Content\Pages\Application\Services\PageService;
use App\Domain\Content\Pages\Application\Services\PageServiceContract;
use Illuminate\Support\ServiceProvider;

class PagesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PageServiceContract::class, PageService::class);
    }

    public function boot(): void
    {
        // Boot logic if needed
    }
}