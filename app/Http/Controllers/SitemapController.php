<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route as RouteFacade;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

class SitemapController
{
    public function index(): Response
    {
        $sitemap = Sitemap::create();

        // Add key named routes if they exist
        $routeNames = [
            'home',
            'faq',
            'blog',
            'pricing',
            'about',
            'contact-us',
            'privacy-policy',
            'terms-of-service',
            'ccpa',
            'affiliate-disclosure',
            'dashboard',
        ];

        foreach ($routeNames as $name) {
            if (RouteFacade::has($name)) {
                $sitemap->add(Url::create(route($name)));
            }
        }

        // Optionally include additional URLs (e.g., blog posts) here.

        return new Response(
            $sitemap->toXml(),
            200,
            ['Content-Type' => 'application/xml; charset=UTF-8'],
        );
    }
}
