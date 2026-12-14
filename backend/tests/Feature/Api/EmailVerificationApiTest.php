<?php

use App\Models\User;
use App\Notifications\VerifyEmailAddress;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

/*
 * Verifying the address: the link of the email, opened with or without a
 * session, and asking for a new one.
 */

beforeEach(function () {
    // Requests come from the SPA, as Sanctum's stateful check expects
    $this->withHeader('Referer', config('app.frontend_url').'/');
});

/**
 * The link of the verification email sent to the user.
 */
function verificationLinkSentTo(User $user): string
{
    $link = null;
    Notification::assertSentTo($user, VerifyEmailAddress::class, function (VerifyEmailAddress $notification) use ($user, &$link) {
        $link = $notification->toMail($user)->actionUrl;

        return true;
    });

    return $link;
}

/**
 * The API request the SPA page makes for a link: same path and query.
 */
function apiPathFor(string $spaLink): string
{
    $prefix = config('app.frontend_url').'/account/verify-email/';
    expect($spaLink)->toStartWith($prefix);

    return '/api/email/verify/'.substr($spaLink, strlen($prefix));
}

/**
 * A signed verification path for the account, valid for the given minutes,
 * for its current address unless another hash is given.
 */
function signedApiPath(User $user, ?string $hash = null, int $minutes = 60): string
{
    return URL::temporarySignedRoute(
        'api.verification.verify',
        now()->addMinutes($minutes),
        ['id' => $user->id, 'hash' => $hash ?? sha1($user->email)],
        absolute: false,
    );
}

test('registration sends a link to the front end', function () {
    Notification::fake();

    $this->postJson('/api/register', registrationForm())->assertCreated();

    $user = User::where('email', 'test@example.com')->firstOrFail();
    expect($user->email_verified_at)->toBeNull();
    Notification::assertSentTo($user, VerifyEmailAddress::class);
    apiPathFor(verificationLinkSentTo($user));
});

test('the link of the email verifies the address without login', function () {
    Notification::fake();
    $this->postJson('/api/register', registrationForm())->assertCreated();
    $user = User::where('email', 'test@example.com')->firstOrFail();
    $path = apiPathFor(verificationLinkSentTo($user));

    // The link is opened on another device: no session
    $this->app['auth']->guard('web')->logout();
    Event::fake([Verified::class]);

    $this->postJson($path)->assertOk()->assertJson(['status' => 'verified']);

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    Event::assertDispatched(Verified::class);
});

test('a used link reports the address as already verified', function () {
    $user = User::factory()->create();

    $this->postJson(signedApiPath($user))->assertOk()->assertJson(['status' => 'already-verified']);
});

test('an expired link is refused', function () {
    $user = User::factory()->unverified()->create();
    $path = signedApiPath($user, minutes: 60);

    $this->travel(61)->minutes();

    $this->postJson($path)->assertForbidden();
    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('a tampered link is refused', function () {
    $user = User::factory()->unverified()->create();
    $other = User::factory()->unverified()->create();

    // Same signature, another user's id
    $path = str_replace("/{$user->id}/", "/{$other->id}/", signedApiPath($user));

    $this->postJson($path)->assertForbidden();
    expect($other->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('a link for another address is refused', function () {
    $user = User::factory()->unverified()->create();

    // Validly signed, but for the address the user had before
    $this->postJson(signedApiPath($user, sha1('old@example.com')))->assertForbidden();
    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('logged in users can ask for a new link', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->postJson('/api/email/verification-notification')
        ->assertAccepted()
        ->assertJson(['status' => 'verification-link-sent']);

    Notification::assertSentTo($user, VerifyEmailAddress::class);
});

test('verified users get no new link', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson('/api/email/verification-notification')
        ->assertOk()
        ->assertJson(['status' => 'already-verified']);

    Notification::assertNothingSent();
});

test('guests cannot ask for a new link', function () {
    $this->postJson('/api/email/verification-notification')->assertUnauthorized();
});

test('new links are rate limited', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();

    foreach (range(1, 6) as $attempt) {
        $this->actingAs($user)->postJson('/api/email/verification-notification')->assertAccepted();
    }

    $this->actingAs($user)->postJson('/api/email/verification-notification')->assertTooManyRequests();
});

test('asking for an email change keeps the verified address', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->actingAs($user)
        ->putJson('/api/user/email', ['email' => 'new@example.com', 'current_password' => 'password'])
        ->assertAccepted();

    // The new address is verified by its own link (see EmailChangeApiTest)
    expect($user->fresh()->email_verified_at)->not->toBeNull();
    Notification::assertNotSentTo($user, VerifyEmailAddress::class);
});
