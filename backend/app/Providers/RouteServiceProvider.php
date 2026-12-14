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

        // Registration: a few tries a minute
        // leave room for validation errors, the daily cap stops mass sign-ups
        RateLimiter::for('register', function (Request $request) {
            return [
                Limit::perMinute(5)->by('minute:'.$request->ip()),
                Limit::perDay(20)->by('day:'.$request->ip()),
            ];
        });

        // Conversation messages, per account: a lively chat, not a mail flood
        // (each message emails the other side)
        RateLimiter::for('messages', function (Request $request) {
            return [
                Limit::perMinute(10)->by('minute:'.$request->user()?->id),
                Limit::perDay(200)->by('day:'.$request->user()?->id),
            ];
        });

        // Calls to Stripe (opening and checking checkouts), per user: enough to
        // change plan or retry a few times, not to open sessions in a loop. The
        // card attempts inside the checkout are limited by Stripe itself
        RateLimiter::for('payments', function (Request $request) {
            return [
                Limit::perMinute(10)->by('minute:'.$request->user()?->id),
                Limit::perDay(50)->by('day:'.$request->user()?->id),
            ];
        });
    }
}
