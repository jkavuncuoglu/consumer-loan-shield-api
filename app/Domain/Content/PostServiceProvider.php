<?php

namespace App\Domain\Content;

use App\Domain\Content\Application\Services\PostService;
use App\Domain\Content\Application\Services\PostServiceContract;
use Illuminate\Support\ServiceProvider;

class PostServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PostServiceContract::class, PostService::class);
    }

    public function boot(): void
    {
        // No boot actions for now
    }
}
