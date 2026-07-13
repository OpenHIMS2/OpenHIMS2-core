<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to your application's "home" route.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/home';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Integrating systems pull in bulk, so they get their own, larger budget,
        // counted per API key rather than per IP — several hospitals may share one
        // outbound address.
        RateLimiter::for('fhir', function (Request $request) {
            $key = $request->attributes->get('api_key');

            return Limit::perMinute(300)->by($key?->id ? "key:{$key->id}" : $request->ip());
        });

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            // Stateless: no session, no CSRF — the caller is a server, not a browser.
            Route::middleware(['api', 'throttle:fhir'])
                ->prefix('fhir')
                ->group(base_path('routes/fhir.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }
}
