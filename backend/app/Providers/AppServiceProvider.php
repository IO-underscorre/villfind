<?php

namespace App\Providers;

use Braintree\Gateway;
use Illuminate\Pagination\Paginator;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(Gateway::class, fn () => new Gateway([
            'environment' => config('services.braintree.environment'),
            'merchantId' => config('services.braintree.merchant_id'),
            'publicKey' => config('services.braintree.public_key'),
            'privateKey' => config('services.braintree.private_key'),
        ]));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // A Blade session ended by auth.session (password changed elsewhere) goes
        // to the login page; without this Laravel answers with an empty 401 page
        AuthenticateSession::redirectUsing(fn () => route('login'));

        // One password policy for registration, reset and change (Password::defaults()).
        // In production, passwords found in known data breaches are refused too: the
        // check sends only the first characters of the password's SHA-1 hash to
        // Have I Been Pwned (k-anonymity), never the password.
        Password::defaults(function () {
            $rule = Password::min(8)->max(32)->mixedCase()->numbers()->symbols();

            return $this->app->isProduction() ? $rule->uncompromised() : $rule;
        });
    }
}
