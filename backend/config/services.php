<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | The keys of the outside services. Villfind uses Stripe; the mail services
    | are Laravel's, ready for MAIL_MAILER (see config/mail.php).
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'stripe' => [
        // The publishable key is public: the API hands it to the checkout page
        'key' => env('STRIPE_KEY'),
        // The secret key, for the backend only: it can charge and refund
        'secret' => env('STRIPE_SECRET'),
        // Signs the events Stripe sends to /api/stripe/webhook
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        // The currency of the plans' prices and of every charge, lower case
        'currency' => env('STRIPE_CURRENCY', 'eur'),
    ],

];
