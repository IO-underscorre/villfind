<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

/**
 * The route files and the rate limiters their routes name.
 */
class RouteServiceProvider extends ServiceProvider
{
    /**
     * Loads routes/api.php under /api with the "api" middleware group, and
     * routes/web.php with the "web" group.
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
     * The limiters, used as "throttle:<name>" in the routes:
     * - api: 60 requests a minute per account, or per IP for guests;
     * - register: a few tries a minute leave room for validation errors, the
     *   daily cap stops mass sign-ups (per IP);
     * - messages: conversation messages per account, a lively chat but not a
     *   mail flood, since each message emails the other side;
     * - payments: calls to Stripe (opening and checking checkouts) per
     *   account, enough to change plan or retry a few times, not to open
     *   sessions in a loop. Stripe limits the card attempts inside a checkout.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('register', function (Request $request) {
            return [
                Limit::perMinute(5)->by('minute:'.$request->ip()),
                Limit::perDay(20)->by('day:'.$request->ip()),
            ];
        });

        RateLimiter::for('messages', function (Request $request) {
            return [
                Limit::perMinute(10)->by('minute:'.$request->user()?->id),
                Limit::perDay(200)->by('day:'.$request->user()?->id),
            ];
        });

        RateLimiter::for('payments', function (Request $request) {
            return [
                Limit::perMinute(10)->by('minute:'.$request->user()?->id),
                Limit::perDay(50)->by('day:'.$request->user()?->id),
            ];
        });
    }
}
