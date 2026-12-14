<?php

use App\Models\User;
use App\Notifications\ConfirmNewEmailAddress;
use App\Notifications\EmailAddressChanged;
use App\Notifications\EmailAlreadyRegistered;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;

/*
 * Moving an account to a new address: the request, the link sent to the new
 * inbox, the notices, and every way a link stops working.
 */

const NEW_EMAIL = 'new-lair@example.com';

beforeEach(function () {
    // Requests come from the SPA, as Sanctum's stateful check expects
    $this->withHeader('Referer', config('app.frontend_url').'/');
    Notification::fake();
});

/**
 * The request of the settings page that asks to move the account to a new address.
 */
function requestChange(User $user, string $email = NEW_EMAIL, string $password = 'password'): TestResponse
{
    return test()->actingAs($user)->putJson('/api/user/email', [
        'email' => $email,
        'current_password' => $password,
    ]);
}

/**
 * The API path of the link the user received, as the SPA page posts it.
 */
function changeLinkSentTo(string $email): string
{
    $link = null;

    Notification::assertSentOnDemand(
        ConfirmNewEmailAddress::class,
        function (ConfirmNewEmailAddress $notification, array $channels, AnonymousNotifiable $notifiable) use ($email, &$link) {
            if ($notifiable->routes['mail'] !== $email) {
                return false;
            }
            $link = $notification->toMail($notifiable)->actionUrl;

            return true;
        },
    );

    $prefix = config('app.frontend_url').'/account/confirm-email/';
    expect($link)->toStartWith($prefix);

    return '/api/email/change/'.substr($link, strlen($prefix));
}

test('a change waits for the link sent to the new address', function () {
    $user = User::factory()->create(['email' => 'old-lair@example.com']);

    requestChange($user)
        ->assertAccepted()
        ->assertJsonPath('data.email', 'old-lair@example.com')
        ->assertJsonPath('data.pending_email', NEW_EMAIL);

    changeLinkSentTo(NEW_EMAIL);
    expect($user->fresh()->email)->toBe('old-lair@example.com');
});

test('the link moves the account and tells the old address', function () {
    $user = User::factory()->unverified()->create(['email' => 'old-lair@example.com']);
    requestChange($user)->assertAccepted();

    // No login needed: the link can be opened on another device
    $this->app['auth']->forgetGuards();
    $this->postJson(changeLinkSentTo(NEW_EMAIL))
        ->assertOk()
        ->assertJsonPath('status', 'email-changed');

    $user->refresh();
    expect($user->email)->toBe(NEW_EMAIL);
    expect($user->pending_email)->toBeNull();

    // Opening the link proved access to the new inbox
    expect($user->email_verified_at)->not->toBeNull();
    Notification::assertSentOnDemand(
        EmailAddressChanged::class,
        fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'old-lair@example.com'
            && $notification->newEmail === NEW_EMAIL,
    );
});

test('a link works only once', function () {
    $user = User::factory()->create();
    requestChange($user)->assertAccepted();
    $link = changeLinkSentTo(NEW_EMAIL);

    $this->postJson($link)->assertOk();
    $this->postJson($link)->assertForbidden();
});

test('a newer request makes the older link invalid', function () {
    $user = User::factory()->create();
    requestChange($user)->assertAccepted();
    $olderLink = changeLinkSentTo(NEW_EMAIL);

    requestChange($user, 'other-lair@example.com')->assertAccepted();

    $this->postJson($olderLink)->assertForbidden();
    $this->postJson(changeLinkSentTo('other-lair@example.com'))->assertOk();
    expect($user->fresh()->email)->toBe('other-lair@example.com');
});

test('a cancelled change makes the link invalid', function () {
    $user = User::factory()->create();
    requestChange($user)->assertAccepted();
    $link = changeLinkSentTo(NEW_EMAIL);

    $this->deleteJson('/api/user/pending-email')
        ->assertOk()
        ->assertJsonPath('data.pending_email', null);

    $this->postJson($link)->assertForbidden();
    expect($user->fresh()->email)->not->toBe(NEW_EMAIL);
});

test('a tampered or expired link is refused', function () {
    $user = User::factory()->create();
    requestChange($user)->assertAccepted();
    $link = changeLinkSentTo(NEW_EMAIL);

    $this->postJson(str_replace(sha1(NEW_EMAIL), sha1('evil@example.com'), $link))->assertForbidden();

    $this->travel(61)->minutes();
    $this->postJson($link)->assertForbidden();

    expect($user->fresh()->email)->not->toBe(NEW_EMAIL);
});

test('a signed link for another address is refused', function () {
    $user = User::factory()->create();
    requestChange($user)->assertAccepted();

    // Even a valid signature needs the hash of the pending address
    $path = URL::temporarySignedRoute(
        'api.email.change.confirm',
        now()->addHour(),
        ['id' => $user->id, 'hash' => sha1('evil@example.com')],
        absolute: false,
    );

    $this->postJson($path)->assertForbidden();
});

test('an address with an account gets a notice and the same answer', function () {
    User::factory()->create(['email' => 'taken@example.com']);
    $user = User::factory()->create();

    // The answer does not tell that the address is registered
    requestChange($user, 'taken@example.com')
        ->assertAccepted()
        ->assertJsonPath('data.pending_email', 'taken@example.com');

    Notification::assertSentOnDemand(
        EmailAlreadyRegistered::class,
        fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'taken@example.com',
    );

    // The notice, and no confirmation link
    Notification::assertCount(1);
});

test('an address taken after the request is refused at confirmation', function () {
    $user = User::factory()->create(['email' => 'old-lair@example.com']);
    requestChange($user)->assertAccepted();
    $link = changeLinkSentTo(NEW_EMAIL);

    User::factory()->create(['email' => NEW_EMAIL]);

    $this->postJson($link)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');

    $user->refresh();
    expect($user->email)->toBe('old-lair@example.com');
    expect($user->pending_email)->toBeNull();
});

test('the current password must be right', function () {
    $user = User::factory()->create();

    requestChange($user, password: 'wrong-password')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('current_password');

    expect($user->fresh()->pending_email)->toBeNull();
    Notification::assertNothingSent();
});

test('the new address must be valid and different', function () {
    $user = User::factory()->create(['email' => 'old-lair@example.com']);

    requestChange($user, 'not-an-email')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');

    requestChange($user, 'old-lair@example.com')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email' => 'This is already your email address.']);

    Notification::assertNothingSent();
});

test('guests cannot change an email', function () {
    $this->putJson('/api/user/email', ['email' => NEW_EMAIL, 'current_password' => 'password'])
        ->assertUnauthorized();
    $this->deleteJson('/api/user/pending-email')->assertUnauthorized();
});

test('requests are rate limited', function () {
    $user = User::factory()->create();

    foreach (range(1, 6) as $attempt) {
        requestChange($user, password: 'wrong-password')->assertUnprocessable();
    }

    requestChange($user)->assertTooManyRequests();
    expect($user->fresh()->pending_email)->toBeNull();
});
