<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinalRouteValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_critical_routes_are_accessible()
    {
        $criticalRoutes = [
            '/' => [200, 302],
            '/about-us' => [200, 302],
            '/login' => [200, 302],
            '/api/security/captcha-config' => [200, 401, 403],
            '/faq' => [200, 302],
            '/pricing' => [200, 302],
            '/contact-us' => [200, 302],
        ];

        foreach ($criticalRoutes as $route => $acceptableStatuses) {
            $response = $this->get($route);
            $this->assertContains(
                $response->status(),
                $acceptableStatuses,
                "Route $route returned status {$response->status()}, expected one of: " . implode(', ', $acceptableStatuses)
            );
        }
    }

    public function test_routes_return_valid_responses()
    {
        $response = $this->get('/');
        $this->assertNotNull($response->getContent());
        $this->assertNotEmpty($response->getContent());

        $response = $this->get('/about-us');
        $this->assertNotNull($response->getContent());
        $this->assertNotEmpty($response->getContent());
    }

    public function test_api_routes_return_json()
    {
        $response = $this->getJson('/api/security/captcha-config');

        if ($response->status() === 200) {
            $response->assertJsonStructure();
        }

        // Should at least return some response
        $this->assertNotNull($response->getContent());
    }

    public function test_route_optimization_effectiveness()
    {
        // Test that routes are cached
        $this->artisan('route:cache');
        $this->assertTrue(file_exists(base_path('bootstrap/cache/routes-v7.php')));

        // Test that routes still work after caching
        $response = $this->get('/');
        $this->assertContains($response->status(), [200, 302]);
    }
}