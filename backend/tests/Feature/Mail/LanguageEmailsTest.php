<?php

use App\Actions\RequestEmailChange;
use App\Models\User;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mime\Email;

/*
 * The language of the emails: the account's own, never the one of the
 * request that sends them.
 */

/**
 * The last email the array mailer delivered. Tests queue synchronously, so
 * this is the email exactly as its reader gets it.
 */
function lastDeliveredEmail(): Email
{
    return Mail::mailer()->getSymfonyTransport()->messages()->last()->getOriginalMessage();
}

test('an italian account gets its emails in italian', function () {
    $user = User::factory()->unverified()->create(['locale' => 'it']);

    $user->sendEmailVerificationNotification();

    $email = lastDeliveredEmail();
    expect($email->getSubject())->toBe('Conferma il tuo indirizzo email');
    expect($email->getHtmlBody())
        ->toContain('Il link scade tra 60 minuti.')
        ->toContain('La ciurma di Villfind')
        ->toContain('Ricevi questa email perché questo indirizzo è usato da un account su')
        ->toContain('Se il pulsante')
        ->not->toContain('Confirm');
});

test('an english account gets its emails in english whatever the language of the request', function () {
    $user = User::factory()->create(['locale' => 'en']);
    App::setLocale('it');

    $user->sendPasswordResetNotification('a-token');

    expect(lastDeliveredEmail()->getSubject())->toBe('Reset your password');
});

test('the link to a new address is written in the language of the account that asked for it', function () {
    $user = User::factory()->create(['locale' => 'it']);

    app(RequestEmailChange::class)->handle($user, 'new@example.com');

    $email = lastDeliveredEmail();
    expect($email->getTo()[0]->getAddress())->toBe('new@example.com');
    expect($email->getSubject())->toBe('Conferma il tuo nuovo indirizzo email');
});

test('the notice to a taken address is written in the language of the account that owns it', function () {
    $user = User::factory()->create(['locale' => 'it']);
    User::factory()->create(['email' => 'taken@example.com', 'locale' => 'en']);

    app(RequestEmailChange::class)->handle($user, 'taken@example.com');

    expect(lastDeliveredEmail()->getSubject())->toBe('This address already has an account');
});

test('the contact form email follows the language of the villain owner', function () {
    [$owner, $villain] = $this->createMismatchedVillains();
    $owner->forceFill(['locale' => 'it'])->save();

    $this->postJson('/api/sent-message', contactMessage($villain->id))->assertCreated();

    $email = lastDeliveredEmail();
    expect($email->getTo()[0]->getAddress())->toBe($owner->email);
    expect($email->getSubject())->toBe('Nuovo messaggio da A Fan');
    expect($email->getHtmlBody())->toContain('Leggi il messaggio');
});
