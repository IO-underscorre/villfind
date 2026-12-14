<?php

use App\Models\Conversation;
use App\Models\Skill;
use App\Models\Universe;
use App\Models\User;
use App\Models\Villain;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreatesVillains;
use Tests\Feature\Api\Dashboard\DashboardRequests;
use Tests\TestCase;

/*
 * Feature tests run inside the Laravel application, on the villfind_testing
 * database (see phpunit.xml), which RefreshDatabase migrates once and rolls
 * back after each test. Unit tests run on plain PHPUnit, without the app.
 */
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class, CreatesVillains::class)
    ->in('Feature');

pest()->use(DashboardRequests::class)
    ->beforeEach(function () {
        // Requests come from the SPA, as Sanctum's stateful check expects
        $this->withHeader('Referer', config('app.frontend_url').'/');
    })
    ->in('Feature/Api/Dashboard');

/**
 * The fields of the registration form, for a user and their villain.
 *
 * @return array<string, mixed>
 */
function registrationForm(array $overrides = []): array
{
    $universe = Universe::firstOrCreate(['name' => 'Test Universe']);
    $skills = collect(['Teleportation', 'Mind Control'])->map(fn ($name) => Skill::firstOrCreate(['name' => $name]));

    return array_merge([
        'name' => 'Test Villain',
        'email' => 'test@example.com',
        'universe_id' => $universe->id,
        'skills' => $skills->pluck('id')->all(),
        'password' => 'Villain#2026',
        'password_confirmation' => 'Villain#2026',
    ], $overrides);
}

/**
 * A conversation between the client and the villain, with the client's first
 * message, written as the API does.
 */
function conversationBetween(User $client, Villain $villain, string $body = 'Can you ruin my rival?'): Conversation
{
    $conversation = $client->conversations()->forceCreate(['villain_id' => $villain->id]);
    $conversation->addMessage(fromVillain: false, body: $body);

    return $conversation;
}

/**
 * The fields of the contact form on a villain's page.
 *
 * @return array<string, mixed>
 */
function contactMessage(int $villainId): array
{
    return [
        'villain_id' => $villainId,
        'full_name' => 'A Fan',
        'email' => 'fan@example.com',
        'content' => 'A message long enough to be valid.',
    ];
}
