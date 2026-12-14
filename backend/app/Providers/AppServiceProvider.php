<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Stripe\Service\Checkout\SessionService;
use Stripe\StripeClient;

/**
 * The Stripe client and the password policy.
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Binds one Stripe client, which builds without a secret key: only its
     * calls fail then. Checkout Sessions, the only Stripe API the application
     * calls, is bound on its own, so that tests replace it without touching
     * the network.
     */
    public function register(): void
    {
        $this->app->singleton(StripeClient::class, fn () => new StripeClient([
            'api_key' => config('services.stripe.secret') ?: null,
        ]));

        $this->app->bind(SessionService::class, fn ($app) => $app->make(StripeClient::class)->checkout->sessions);
    }

    /**
     * One password policy for registration, reset and change
     * (Password::defaults()): 8 to 32 characters, with upper and lower case
     * letters, a number and a symbol. In production, passwords found in known
     * data breaches are refused too: the check sends only the first characters
     * of the password's SHA-1 hash to Have I Been Pwned (k-anonymity), never
     * the password.
     */
    public function boot(): void
    {
        Password::defaults(function () {
            $rule = Password::min(8)->max(32)->mixedCase()->numbers()->symbols();

            return $this->app->isProduction() ? $rule->uncompromised() : $rule;
        });
    }
}
