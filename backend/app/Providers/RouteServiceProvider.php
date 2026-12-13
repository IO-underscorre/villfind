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
     * The path to the "home" route for your application.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/admin';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        $this->configureRateLimiting();

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }

    /**
     * Configure the rate limiters for the application.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Registration, from the SPA and from the Blade form: a few tries a minute
        // leave room for validation errors, the daily cap stops mass sign-ups
        RateLimiter::for('register', function (Request $request) {
            return [
                Limit::perMinute(5)->by('minute:'.$request->ip()),
                Limit::perDay(20)->by('day:'.$request->ip()),
            ];
        });

        // Calls to Braintree (client tokens and payments), per user: enough for
        // a few attempts with a declined card, not for testing stolen ones
        RateLimiter::for('payments', function (Request $request) {
            return [
                Limit::perMinute(10)->by('minute:'.$request->user()?->id),
                Limit::perDay(50)->by('day:'.$request->user()?->id),
            ];
        });
    }
}
