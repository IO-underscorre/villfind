<?php

use App\Actions\RequestEmailChange;
use App\Models\User;
use App\Notifications\ConfirmNewEmailAddress;
use App\Notifications\EmailAddressChanged;
use App\Notifications\EmailAlreadyRegistered;
use App\Notifications\PasswordChanged;
use App\Notifications\ResetPasswordLink;
use App\Notifications\VerifyEmailAddress;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

/*
 * The account emails: their look, their queueing, and what a queued job
 * must not expose.
 */

test('the verification email has the villfind look', function () {
    $user = User::factory()->unverified()->create();
    $mail = (new VerifyEmailAddress)->toMail($user);
    $html = (string) $mail->render();

    expect($mail->subject)->toBe('Confirm your email address');
    // Absolute, or mail clients cannot load it
    expect($html)->toContain('src="'.config('app.url').'/images/mail/logo.png"');
    expect($html)->toContain('#35005f');
    expect($html)->toContain(e($mail->actionUrl));
    expect($html)->not->toContain('laravel.com');
});

test('account emails are queued', function () {
    Queue::fake();
    $user = User::factory()->unverified()->create();

    $user->sendEmailVerificationNotification();
    $user->sendPasswordResetNotification('a-token');

    Queue::assertPushed(SendQueuedNotifications::class, fn ($job) => $job->notification instanceof VerifyEmailAddress);
    Queue::assertPushed(SendQueuedNotifications::class, fn ($job) => $job->notification instanceof ResetPasswordLink);
});

test('queued emails do not expose the address or the token', function () {
    config(['queue.default' => 'database']);
    $user = User::factory()->create(['email' => 'doom@example.com']);

    $user->sendPasswordResetNotification('secret-reset-token');

    $payload = DB::table('jobs')->value('payload');
    expect($payload)->not->toBeNull();
    expect($payload)->not->toContain('secret-reset-token');
    expect($payload)->not->toContain('doom@example.com');
});

test('the reset email has the villfind look', function () {
    $user = User::factory()->create();
    $mail = (new ResetPasswordLink('a-token'))->toMail($user);
    $html = (string) $mail->render();

    expect($mail->subject)->toBe('Reset your password');
    expect($html)->toContain('Choose a new password');
    expect($html)->toContain(e($mail->actionUrl));
    expect($html)->toContain(config('app.frontend_url'));
});

test('the email change emails have the villfind look', function () {
    $user = User::factory()->create();
    $notifiable = Notification::route('mail', 'new-lair@example.com');

    $confirm = (new ConfirmNewEmailAddress($user, 'new-lair@example.com'))->toMail($notifiable);
    expect($confirm->subject)->toBe('Confirm your new email address');
    expect($confirm->actionUrl)->toStartWith(config('app.frontend_url')."/account/confirm-email/{$user->id}/".sha1('new-lair@example.com').'?expires=');
    expect((string) $confirm->render())->toContain('#35005f');

    $taken = (new EmailAlreadyRegistered)->toMail($notifiable);
    expect($taken->subject)->toBe('This address already has an account');
    expect($taken->actionUrl)->toBe(config('app.frontend_url').'/account/forgot-password');

    // The old inbox may no longer be the owner's: the new address is masked
    $changed = (string) (new EmailAddressChanged('new-lair@example.com'))->toMail($notifiable)->render();
    expect($changed)->toContain('n•••@example.com');
    expect($changed)->not->toContain('new-lair@example.com');
});

test('queued email change links do not expose the addresses', function () {
    config(['queue.default' => 'database']);
    $user = User::factory()->create(['email' => 'doom@example.com']);

    (new RequestEmailChange)->handle($user, 'new-lair@example.com');

    $payload = DB::table('jobs')->value('payload');
    expect($payload)->not->toBeNull();
    expect($payload)->not->toContain('new-lair@example.com');
    expect($payload)->not->toContain('doom@example.com');
});

test('the password change notice leads to a reset', function () {
    $user = User::factory()->create();

    $mail = (new PasswordChanged)->toMail($user);

    expect($mail->subject)->toBe('Your password was changed');
    expect($mail->actionUrl)->toBe(config('app.frontend_url').'/account/forgot-password');
    expect((string) $mail->render())->toContain('#35005f');
});
