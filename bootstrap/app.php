<?php

use App\Domain\Content\ContentServiceProvider;
use App\Domain\Content\Posts\Presentation\Console\Commands\PublishScheduledPosts;
use App\Domain\Security\SecurityServiceProvider;
use App\Domain\Users\Console\Commands\UserDelete;
use App\Domain\Users\Console\Commands\UserUpdate;
use App\Domain\Users\UsersServiceProvider;
use App\Domain\Users\Console\Commands\UserCreate;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Console\Scheduling\Schedule;
use Inertia\Inertia;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;
use Spatie\LaravelImageOptimizer\Middlewares\OptimizeImages;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        // Allow waitlist submissions during maintenance
        $middleware->preventRequestsDuringMaintenance(except: [
            '/waitlist',
        ]);

        // Allow waitlist submissions without CSRF (page is static during maintenance)
        $middleware->validateCsrfTokens(except: [
            '/waitlist',
        ]);

        // Register middleware aliases for roles & permissions
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'optimizeImages' => OptimizeImages::class,
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,

        ]);

        $middleware->statefulApi();
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Render unauthorized and unauthenticated as Inertia pages
        $exceptions->renderable(function (AuthorizationException|AccessDeniedHttpException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Forbidden'], 403);
            }

            return Inertia::render('errors/Unauthorized', [
                'title' => 'Forbidden',
                'message' => 'You do not have permission to access this page.',
            ])->toResponse($request)->setStatusCode(403);
        });

        // 404 Not Found -> Inertia errors/NotFound
        $exceptions->renderable(function (NotFoundHttpException $e, $request) {
            if ($request->expectsJson()) {
                return null;
            }

            return Inertia::render('errors/NotFound', [
                'title' => 'Page not found',
                'message' => 'The page you’re looking for doesn’t exist or has moved.',
            ])->toResponse($request)->setStatusCode(404);
        });

        // 503 Maintenance via MaintenanceModeException
        $exceptions->renderable(function (Exception $e, $request) {
            if ($request->expectsJson()) {
                return null;
            }
            // Decide which error page to show based on persisted selection
            $component = 'errors/Maintenance';

            try {
                $p = storage_path('framework/maintenance_display.json');
                if (is_file($p)) {
                    $data = @json_decode((string) file_get_contents($p), true);
                    if (is_array($data) && ($data['display'] ?? null) === 'coming_soon') {
                        $component = 'errors/ComingSoon';
                    }
                }
            } catch (\Throwable $t) {
                // fallback to default component
            }

            return Inertia::render($component, [
                'title' => $component === 'errors/ComingSoon' ? 'Coming Soon' : 'We’ll be right back',
                'message' => $component === 'errors/ComingSoon'
                    ? 'We’re working hard behind the scenes. Check back soon.'
                    : 'The site is temporarily down for maintenance.',
            ])->toResponse($request)->setStatusCode(503);
        });

        // 503 Maintenance via generic HttpException
        $exceptions->renderable(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, $request) {
            if (method_exists($e, 'getStatusCode') && $e->getStatusCode() === 503) {
                if ($request->expectsJson()) {
                    return null;
                }

                $component = 'errors/Maintenance';

                try {
                    $p = storage_path('framework/maintenance_display.json');
                    if (is_file($p)) {
                        $data = @json_decode((string) file_get_contents($p), true);
                        if (is_array($data) && ($data['display'] ?? null) === 'coming_soon') {
                            $component = 'errors/ComingSoon';
                        }
                    }
                } catch (\Throwable $t) {
                    // fallback to default
                }

                return Inertia::render($component, [
                    'title' => $component === 'errors/ComingSoon' ? 'Coming Soon' : 'We’ll be right back',
                    'message' => $component === 'errors/ComingSoon'
                        ? 'We’re working hard behind the scenes. Check back soon.'
                        : 'The site is temporarily down for maintenance.',
                ])->toResponse($request)->setStatusCode(503);
            }

            return null;
        });

        $exceptions->renderable(function (AuthenticationException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated'], 401);
            }

            return redirect()->guest(route('login'));
        });
    })
    ->withProviders(require __DIR__.'/providers.php')
    ->withCommands(require __DIR__.'/commands.php')
    ->withSchedule(function (Schedule $schedule) {
        $schedule->command('content:publish-scheduled')->everyMinute();
    })
    ->create();
