<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Stripe\Service\Checkout\SessionService;
use Stripe\StripeClient;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Without a secret key the client still builds: only its calls fail
        $this->app->singleton(StripeClient::class, fn () => new StripeClient([
            'api_key' => config('services.stripe.secret') ?: null,
        ]));

        // Checkout Sessions, the only Stripe API the app calls: bound on its
        // own so that tests can replace it without touching the network
        $this->app->bind(SessionService::class, fn ($app) => $app->make(StripeClient::class)->checkout->sessions);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {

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
