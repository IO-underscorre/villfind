<?php

use App\Models\User;
use Illuminate\Support\Facades\File;

/*
 * Languages: the API's answers in the language the site asks for, the
 * account's language for its emails, and an Italian line for every English
 * one.
 */

beforeEach(function () {
    // Requests come from the SPA, as Sanctum's stateful check expects
    $this->withHeader('Referer', config('app.frontend_url').'/');
});

test('the api answers in the language the site asks for', function () {
    $this->withHeader('Accept-Language', 'it')
        ->postJson('/api/login', [])
        ->assertUnprocessable()
        ->assertHeader('Content-Language', 'it')
        ->assertJsonPath('errors.email.0', 'Il campo email è obbligatorio.');

    $this->withHeader('Accept-Language', 'en')
        ->postJson('/api/login', [])
        ->assertHeader('Content-Language', 'en')
        ->assertJsonPath('errors.email.0', 'The email field is required.');
});

test('an unsupported language falls back to english', function () {
    $this->withHeader('Accept-Language', 'fr-FR,fr;q=0.9')
        ->postJson('/api/login', [])
        ->assertHeader('Content-Language', 'en')
        ->assertJsonPath('errors.email.0', 'The email field is required.');
});

test('the italian messages name the fields in italian', function () {
    $this->withHeader('Accept-Language', 'it-IT,it;q=0.9')
        ->postJson('/api/register', ['name' => 'A'])
        ->assertJsonPath('errors.name.0', 'Il campo nome deve avere almeno 2 caratteri.');
});

test('a new account keeps the language it registered in', function () {
    $this->withHeader('Accept-Language', 'it')
        ->postJson('/api/register', [
            'name' => 'Gianna',
            'email' => 'gianna@example.com',
            'password' => 'Villain#2026',
            'password_confirmation' => 'Villain#2026',
        ])
        ->assertCreated()
        ->assertJsonPath('data.locale', 'it');

    expect(User::where('email', 'gianna@example.com')->value('locale'))->toBe('it');
});

test('an account changes its language', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->putJson('/api/user/locale', ['locale' => 'it'])
        ->assertOk()
        ->assertJsonPath('data.locale', 'it');

    expect($user->fresh()->preferredLocale())->toBe('it');

    $this->putJson('/api/user/locale', ['locale' => 'fr'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('locale');
});

test('the api writes its own messages in italian', function () {
    $this->withHeader('Accept-Language', 'it')
        ->getJson('/api/villain/nobody')
        ->assertNotFound()
        ->assertJsonPath('message', 'Villain non trovato.');

    $this->actingAs(User::factory()->create())
        ->withHeader('Accept-Language', 'it')
        ->getJson('/api/dashboard/messages')
        ->assertJsonPath('message', 'Non hai ancora un villain: crealo prima.');

    // A message of a form request of its own, besides Laravel's
    $user = User::factory()->create();
    $this->actingAs($user)
        ->withHeader('Accept-Language', 'it')
        ->putJson('/api/user/email', ['email' => $user->email, 'current_password' => 'password'])
        ->assertJsonValidationErrors(['email' => 'Questo è già il tuo indirizzo email.']);
});

test('every message the api and its emails translate has its italian line', function () {
    $italian = json_decode(file_get_contents(lang_path('it.json')), true);
    $sources = collect([...File::allFiles(app_path()), ...File::allFiles(resource_path('views'))])
        ->map(fn ($file) => $file->getContents())
        ->implode("\n");

    // Keys with placeholders are followed by their replacements
    preg_match_all("/__\\('((?:[^'\\\\]|\\\\.)+)'\\s*[,)]/", $sources, $matches);

    $missing = collect($matches[1])
        ->map(fn (string $key) => stripslashes($key))
        ->reject(fn (string $key) => array_key_exists($key, $italian))
        ->values()
        ->all();

    expect($missing)->toBe([]);
});
