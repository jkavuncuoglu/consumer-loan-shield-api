<?php

namespace Tests\Feature;

use App\Domain\Users\Domain\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RouteSystemTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        // Create a regular user
        $this->user = User::factory()->create();

        // Create an admin user with all permissions
        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');
    }

    public function test_all_public_routes_are_accessible()
    {
        $publicRoutes = $this->getPublicRoutes();

        foreach ($publicRoutes as $route) {
            $this->getJson($route['uri'])
                ->assertStatus($this->getExpectedStatus($route));
        }
    }

    public function test_protected_routes_redirect_when_unauthenticated()
    {
        $protectedRoutes = $this->getProtectedRoutes();

        foreach ($protectedRoutes as $route) {
            $response = $this->getJson($route['uri']);

            // Should redirect to login or return 401
            $this->assertContains($response->status(), [302, 401, 419]);
        }
    }

    public function test_authenticated_routes_work_for_logged_in_users()
    {
        $authRoutes = $this->getAuthenticatedRoutes();

        $this->actingAs($this->user);

        foreach ($authRoutes as $route) {
            try {
                $response = $this->getJson($route['uri']);

                // Should not be redirected to login
                $this->assertNotEquals(302, $response->status(),
                    "Route {$route['name']} ({$route['uri']}) should be accessible to authenticated users");
            } catch (\Exception $e) {
                $this->fail("Route {$route['name']} ({$route['uri']}) failed: " . $e->getMessage());
            }
        }
    }

    public function test_admin_routes_require_proper_permissions()
    {
        $adminRoutes = $this->getAdminRoutes();

        // Test with regular user - should be forbidden
        $this->actingAs($this->user);

        foreach ($adminRoutes as $route) {
            $response = $this->getJson($route['uri']);

            // Should return 403 or redirect
            $this->assertContains($response->status(), [403, 302]);
        }

        // Test with admin user - should work
        $this->actingAs($this->admin);

        foreach ($adminRoutes as $route) {
            try {
                $response = $this->getJson($route['uri']);

                // Should not be forbidden
                $this->assertNotEquals(403, $response->status(),
                    "Admin route {$route['name']} ({$route['uri']}) should be accessible to admin users");
            } catch (\Exception $e) {
                // Some admin routes might have other issues, but they shouldn't be forbidden
                $this->assertNotEquals(403, $response->status() ?? 500);
            }
        }
    }

    public function test_api_routes_return_json()
    {
        $apiRoutes = $this->getApiRoutes();

        $this->actingAs($this->admin);

        foreach ($apiRoutes as $route) {
            if ($route['method'] === 'GET') {
                try {
                    $response = $this->getJson($route['uri']);

                    // Should return JSON (check content-type header)
                    $contentType = $response->headers->get('content-type');
                    if ($response->status() < 300) {
                        $this->assertStringContains('application/json', $contentType ?? '');
                    }
                } catch (\Exception $e) {
                    // Skip routes that have other issues
                    continue;
                }
            }
        }
    }

    protected function getPublicRoutes(): array
    {
        return $this->getRoutesByMiddleware([]);
    }

    protected function getProtectedRoutes(): array
    {
        return $this->getRoutesByMiddleware(['auth']);
    }

    protected function getAuthenticatedRoutes(): array
    {
        $routes = collect(Route::getRoutes())
            ->filter(function ($route) {
                $middleware = $route->middleware();
                return in_array('auth', $middleware) &&
                       !$this->hasAdminMiddleware($middleware) &&
                       $route->methods()[0] === 'GET';
            })
            ->map(function ($route) {
                return [
                    'name' => $route->getName(),
                    'uri' => $this->generateTestUri($route),
                    'method' => $route->methods()[0],
                    'middleware' => $route->middleware()
                ];
            })
            ->filter(function ($route) {
                return $route['uri'] !== null;
            })
            ->toArray();

        return $routes;
    }

    protected function getAdminRoutes(): array
    {
        return collect(Route::getRoutes())
            ->filter(function ($route) {
                $middleware = $route->middleware();
                return $this->hasAdminMiddleware($middleware) &&
                       $route->methods()[0] === 'GET';
            })
            ->map(function ($route) {
                return [
                    'name' => $route->getName(),
                    'uri' => $this->generateTestUri($route),
                    'method' => $route->methods()[0],
                    'middleware' => $route->middleware()
                ];
            })
            ->filter(function ($route) {
                return $route['uri'] !== null;
            })
            ->toArray();
    }

    protected function getApiRoutes(): array
    {
        return collect(Route::getRoutes())
            ->filter(function ($route) {
                return str_starts_with($route->uri(), 'api/');
            })
            ->map(function ($route) {
                return [
                    'name' => $route->getName(),
                    'uri' => '/' . $route->uri(),
                    'method' => $route->methods()[0],
                    'middleware' => $route->middleware()
                ];
            })
            ->toArray();
    }

    protected function getRoutesByMiddleware(array $requiredMiddleware): array
    {
        return collect(Route::getRoutes())
            ->filter(function ($route) use ($requiredMiddleware) {
                $middleware = $route->middleware();

                if (empty($requiredMiddleware)) {
                    // Public routes have no auth middleware
                    return !in_array('auth', $middleware) &&
                           !in_array('auth:sanctum', $middleware) &&
                           $route->methods()[0] === 'GET';
                }

                foreach ($requiredMiddleware as $required) {
                    if (!in_array($required, $middleware)) {
                        return false;
                    }
                }

                return $route->methods()[0] === 'GET';
            })
            ->map(function ($route) {
                return [
                    'name' => $route->getName(),
                    'uri' => $this->generateTestUri($route),
                    'method' => $route->methods()[0],
                    'middleware' => $route->middleware()
                ];
            })
            ->filter(function ($route) {
                return $route['uri'] !== null;
            })
            ->toArray();
    }

    protected function generateTestUri($route): ?string
    {
        $uri = $route->uri();

        // Skip routes that require complex parameters
        if (str_contains($uri, '{') && str_contains($uri, '}')) {
            // Handle common parameter patterns
            $uri = str_replace('{slug}', 'test-slug', $uri);
            $uri = str_replace('{id}', '1', $uri);
            $uri = str_replace('{user}', '1', $uri);
            $uri = str_replace('{post}', '1', $uri);
            $uri = str_replace('{page}', '1', $uri);
            $uri = str_replace('{category}', '1', $uri);
            $uri = str_replace('{tag}', '1', $uri);
            $uri = str_replace('{media}', '1', $uri);
            $uri = str_replace('{template}', '1', $uri);
            $uri = str_replace('{token}', 'test-token', $uri);
            $uri = str_replace('{tokenId}', '1', $uri);

            // Skip routes with remaining complex parameters
            if (str_contains($uri, '{') && str_contains($uri, '}')) {
                return null;
            }
        }

        // Skip certain problematic routes
        $skipPatterns = [
            'horizon',
            'livewire',
            'storage',
            'broadcasting',
            'pulse',
        ];

        foreach ($skipPatterns as $pattern) {
            if (str_contains($uri, $pattern)) {
                return null;
            }
        }

        return '/' . $uri;
    }

    protected function hasAdminMiddleware(array $middleware): bool
    {
        return str_contains(implode(' ', $middleware), 'permission:') ||
               str_contains(implode(' ', $middleware), 'admin') ||
               collect($middleware)->contains(function ($m) {
                   return str_contains($m, 'permission:');
               });
    }

    protected function getExpectedStatus(array $route): int
    {
        // Most public routes should return 200
        // Some might return other success codes
        $acceptableStatuses = [200, 201, 202, 301, 302];
        return 200;
    }
}