<?php

namespace Redot;

use Illuminate\Foundation\Application as LaravelApplication;
use Illuminate\Foundation\Configuration\ApplicationBuilder;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;
use Redot\Http\Controllers\FallbackController;
use Redot\Http\Middleware\EnsureDependenciesBuilt;
use Redot\Http\Middleware\Localization;
use Redot\Http\Middleware\LowercaseEmail;
use Redot\Http\Middleware\RoutePermission;
use Throwable;

class Application extends LaravelApplication
{
    /**
     * Configure the application.
     */
    public static function configure(?string $basePath = null): ApplicationBuilder
    {
        return parent::configure($basePath)
            ->withRouting(function () {
                // Keep the shared suite usable when a consuming app disables features.
                if (app()->runningUnitTests() && config('redot.testing.enable_all_features', true)) {
                    config(['redot.features.website-api.enabled' => true]);
                    config(['redot.features.dashboard-api.enabled' => true]);
                    config(['redot.features.website.enabled' => true]);
                    config(['redot.features.dashboard.enabled' => true]);
                }

                // Load the API routes for the website and dashboard
                Route::middleware('api')->as('api.')->prefix('api')->group(function () {
                    if (config('redot.features.website-api.enabled')) {
                        Route::as('website.')->group(base_path(config('redot.paths.routes.website-api')));
                    }

                    if (config('redot.features.dashboard-api.enabled')) {
                        Route::as('dashboard.')->prefix(config('redot.features.dashboard-api.prefix'))->middleware(RoutePermission::class)->group(base_path(config('redot.paths.routes.dashboard-api')));
                    }
                });

                // Load the package and application global routes, so the application can override package routes
                foreach ([__DIR__ . '/../routes/global.php', base_path(config('redot.paths.routes.global'))] as $routes) {
                    Route::as('global.')->middleware(['web', Localization::class . ':website'])->group($routes);
                }

                // Load the website and dashboard routes
                $group = Route::middleware('web');

                if (config('redot.routing.append_locale_to_url')) {
                    $group->prefix('{locale}')->where(['locale' => '([a-zA-Z]{2})']);

                    // Redirect the root URL to the resolved locale
                    Route::middleware(['web', Localization::class . ':website'])->get('/', fn () => redirect(app()->getLocale()));
                }

                $group->group(function () {
                    if (config('redot.features.website.enabled')) {
                        Route::as('website.')->middleware(Localization::class . ':website')->group(base_path(config('redot.paths.routes.website')));
                    }

                    if (config('redot.features.dashboard.enabled')) {
                        Route::as('dashboard.')->prefix(config('redot.features.dashboard.prefix'))->middleware('dashboard')->group(base_path(config('redot.paths.routes.dashboard')));
                    }
                });

                // Load the fallback route
                Route::fallback(FallbackController::class)->middleware(['web', Localization::class . ':website']);
            })

            ->withCommands([base_path('app/Console/Commands'), base_path('routes/console.php')])

            ->withMiddleware(function (Middleware $middleware) {
                $middleware->append(LowercaseEmail::class);

                $middleware->web(remove: [
                    SubstituteBindings::class,
                ]);

                $middleware->web(append: [
                    SubstituteBindings::class,
                    EnsureDependenciesBuilt::class,
                ]);

                $middleware->prependToPriorityList(SubstituteBindings::class, Localization::class);

                $middleware->group('dashboard', [
                    Localization::class . ':dashboard',
                    RoutePermission::class,
                ]);

                $middleware->api(prepend: [
                    EnsureFrontendRequestsAreStateful::class,
                ]);

                $middleware->api(append: [
                    'throttle:api',
                ]);
            })

            ->withExceptions(function (Exceptions $exceptions) {
                $exceptions->shouldRenderJsonWhen(function (Request $request) {
                    return $request->expectsJson() || $request->is('api/*');
                });

                $exceptions->render(function (Throwable $e, Request $request) {
                    if (! $request->expectsJson() && ! $request->is('api/*')) {
                        return null;
                    }

                    return throw_api_exception($e);
                });
            });
    }

    /**
     * Create the application.
     */
    public static function create(?string $basePath = null): LaravelApplication
    {
        return static::configure($basePath)->create();
    }
}
