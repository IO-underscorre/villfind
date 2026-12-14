<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\Admin;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ConversationController;
use App\Http\Controllers\Api\Dashboard;
use App\Http\Controllers\Api\EmailChangeController;
use App\Http\Controllers\Api\EmailVerificationController;
use App\Http\Controllers\Api\PageController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\StripeWebhookController;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Every route of the backend, under /api, in the "api" middleware group
| (see RouteServiceProvider and App\Http\Kernel). First the public API of
| the showcase, open to anyone; then Stripe's webhook; then the SPA's
| session API: sign-in, the account, reviews, conversations, the admin area
| and the dashboard.
|
*/

// The showcase: villains, search, profile pages and the lists of the filters
Route::get('/villains', [PageController::class, 'index']);

Route::get('/skills', [PageController::class, 'allSkills']);
Route::get('/services', [PageController::class, 'allServices']);
Route::get('/universes', [PageController::class, 'allUniverses']);
Route::get('/max-reviews', [PageController::class, 'maxPossibleReviews']);
Route::get('/max-rating', [PageController::class, 'maxRatingValue']);
// The contact form: a few messages per minute and per IP stop spam and mail
// floods. Reviews need an account (see ReviewController).
Route::post('/sent-message', [PageController::class, 'storeMessage'])->middleware('throttle:5,1');
Route::get('/villain/{slug}', [PageController::class, 'villainBySlug']);
Route::get('/list-by-filters', [PageController::class, 'listByFilters']);
Route::get('/active-sponsorship', [PageController::class, 'villainsSponsored']);

// Stripe's events, authenticated by their signature (see StripeWebhookController).
// No per-IP limit: Stripe sends them in bursts from a few addresses.
Route::post('/stripe/webhook', StripeWebhookController::class)
    ->withoutMiddleware(ThrottleRequests::class.':api')
    ->name('stripe.webhook');

// The SPA's session API (see the "spa" middleware group in App\Http\Kernel).
// Every route that needs a logged-in user belongs in this group: outside it
// there is no session, so auth:sanctum would always answer 401.
Route::middleware('spa')->name('api.')->group(function () {
    // Signing in, registering and resetting a forgotten password, for guests
    // only (see RedirectIfAuthenticated)
    Route::middleware('guest')->group(function () {
        Route::post('/login', [AuthController::class, 'login'])->name('login');
        Route::middleware('throttle:register')->group(function () {
            Route::post('/register', [AuthController::class, 'register'])->name('register');
            Route::post('/register/villain', [AuthController::class, 'registerVillain'])->name('register.villain');
        });

        Route::middleware('throttle:6,1')->group(function () {
            Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->name('password.email');
            Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.store');
        });
    });

    // The link of the email, logged in or not (see EmailVerificationController)
    Route::post('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed:relative', 'throttle:6,1'])
        ->name('verification.verify');

    // The link sent to a new address, logged in or not (see EmailChangeController)
    Route::post('/email/change/{id}/{hash}', [EmailChangeController::class, 'confirm'])
        ->middleware(['signed:relative', 'throttle:6,1'])
        ->name('email.change.confirm');

    // Signed-in accounts. Routes for verified accounts only also take the
    // "verified" middleware
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/user', [AuthController::class, 'user'])->name('user');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])
            ->middleware('throttle:6,1')
            ->name('verification.send');

        Route::put('/user/name', [AccountController::class, 'updateName'])->name('user.name.update');
        Route::put('/user/locale', [AccountController::class, 'updateLocale'])->name('user.locale.update');
        Route::delete('/user/pending-email', [AccountController::class, 'cancelEmailChange'])->name('user.email.cancel');

        // These ask for the current password: the rate limit stops guessing it
        // with a stolen session, and floods of confirmation emails
        Route::middleware('throttle:6,1')->group(function () {
            Route::put('/user/email', [AccountController::class, 'updateEmail'])->name('user.email.update');
            Route::put('/user/password', [AccountController::class, 'updatePassword'])->name('user.password.update');
            Route::delete('/user', [AccountController::class, 'destroy'])->name('user.destroy');
        });

        // The account's review of a villain, written by verified accounts only
        Route::middleware('verified')->controller(ReviewController::class)->prefix('villains/{villain}/review')->name('review.')->group(function () {
            Route::get('/', 'show')->name('show');
            Route::middleware('throttle:10,1')->group(function () {
                Route::put('/', 'save')->name('save');
                Route::delete('/', 'destroy')->name('destroy');
            });
        });

        // The account's conversations with villains, as their client. Sending is
        // limited: every message emails the other side
        Route::middleware('verified')->controller(ConversationController::class)->group(function () {
            Route::get('conversations', 'index')->name('conversations.index');
            Route::get('conversations/{conversation}', 'show')->whereNumber('conversation')->name('conversations.show');
            Route::middleware('throttle:messages')->group(function () {
                Route::post('villains/{villain}/conversation', 'start')->name('conversations.start');
                Route::post('conversations/{conversation}/messages', 'reply')->whereNumber('conversation')->name('conversations.reply');
            });
        });

        // The admin area, for verified administrators (see the "admin" gate)
        Route::middleware(['verified', 'can:admin'])->prefix('admin')->name('admin.')->group(function () {
            Route::controller(Admin\VillainController::class)->prefix('villains')->name('villains.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('{villain}/hide', 'hide')->whereNumber('villain')->name('hide');
                Route::post('{villain}/restore', 'restore')->whereNumber('villain')->name('restore');
            });

            Route::apiResource('reviews', Admin\ReviewController::class)->only(['index', 'destroy'])->whereNumber('review');

            Route::get('sponsorships', [Admin\SponsorshipController::class, 'index'])->name('sponsorships.index');

            Route::get('accounts', [Admin\AccountController::class, 'index'])->name('accounts.index');
            Route::put('accounts/{account}/role', [Admin\AccountController::class, 'updateRole'])
                ->whereNumber('account')
                ->name('accounts.role');
        });

        // The dashboard: a verified account managing its villain. Pages about
        // the villain also need one to exist (see EnsureUserHasVillain).
        Route::middleware('verified')->prefix('dashboard')->name('dashboard.')->group(function () {
            Route::post('villain', [Dashboard\VillainController::class, 'store'])->name('villain.store');

            Route::middleware('villain')->group(function () {
                Route::controller(Dashboard\VillainController::class)->prefix('villain')->name('villain.')->group(function () {
                    Route::get('/', 'show')->name('show');
                    Route::put('/', 'update')->name('update');
                    Route::delete('/', 'destroy')->name('destroy');
                });

                Route::apiResource('messages', Dashboard\MessageController::class)->only(['index', 'show', 'destroy']);
                Route::apiResource('reviews', Dashboard\ReviewController::class)->only(['index', 'show']);

                Route::controller(Dashboard\ConversationController::class)->prefix('conversations')->name('conversations.')->group(function () {
                    Route::get('/', 'index')->name('index');
                    Route::get('{conversation}', 'show')->whereNumber('conversation')->name('show');
                    Route::post('{conversation}/messages', 'reply')->whereNumber('conversation')
                        ->middleware('throttle:messages')
                        ->name('reply');
                });
                Route::get('statistics', Dashboard\StatisticsController::class)->name('statistics');

                Route::controller(Dashboard\SponsorshipController::class)->prefix('sponsorships')->name('sponsorships.')->group(function () {
                    Route::get('/', 'index')->name('index');
                    Route::get('orders', 'orders')->name('orders');

                    // Each of these calls Stripe
                    Route::middleware('throttle:payments')->group(function () {
                        Route::post('{sponsorship}/checkout', 'checkout')->name('checkout');
                        Route::get('checkout/{session}', 'checkoutStatus')
                            ->where('session', 'cs_[A-Za-z0-9_]+')
                            ->name('checkout.status');
                    });
                });
            });
        });
    });
});
