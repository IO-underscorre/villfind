<?php

use App\Models\User;

/*
 * Conversations from the villain's side, in the dashboard: the list,
 * reading, replying, and clients who deleted their account.
 */

test('villains list their conversations latest first with unread counts', function () {
    [, $villain] = $this->signInWithVillain();
    $older = conversationBetween(User::factory()->create(['name' => 'Older Client']), $villain);
    $this->travel(1)->minutes();
    $newer = conversationBetween(User::factory()->create(['name' => 'Newer Client']), $villain);
    $newer->addMessage(fromVillain: false, body: 'Still there?');
    conversationBetween(User::factory()->create(), $this->createVillain(name: 'Other Villain'));

    $this->getJson('/api/dashboard/conversations')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.id', $newer->id)
        ->assertJsonPath('data.0.client.name', 'Newer Client')
        ->assertJsonPath('data.0.unread', 2)
        ->assertJsonPath('data.0.last_message.body', 'Still there?')
        ->assertJsonPath('data.1.id', $older->id)
        ->assertJsonMissingPath('data.0.client.email');
});

test('opening a conversation reads the client messages', function () {
    [, $villain] = $this->signInWithVillain();
    $conversation = conversationBetween(User::factory()->create(), $villain);

    $this->getJson("/api/dashboard/conversations/{$conversation->id}")
        ->assertOk()
        ->assertJsonCount(1, 'data.messages')
        ->assertJsonPath('data.messages.0.from_villain', false);

    $this->getJson('/api/dashboard/conversations')->assertJsonPath('data.0.unread', 0);
});

test('villains reply to their clients', function () {
    [, $villain] = $this->signInWithVillain();
    $conversation = conversationBetween(User::factory()->create(), $villain);

    $this->postJson("/api/dashboard/conversations/{$conversation->id}/messages", ['body' => 'Deal.'])
        ->assertCreated()
        ->assertJsonPath('data.body', 'Deal.')
        ->assertJsonPath('data.from_villain', true);

    $this->postJson("/api/dashboard/conversations/{$conversation->id}/messages", ['body' => ''])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('body');

    expect($conversation->messages()->count())->toBe(2);
});

test('villains cannot read or answer another villains conversation', function () {
    $this->signInWithVillain();
    $conversation = conversationBetween(User::factory()->create(), $this->createVillain(name: 'Other Villain'));

    $this->getJson("/api/dashboard/conversations/{$conversation->id}")->assertNotFound();
    $this->postJson("/api/dashboard/conversations/{$conversation->id}/messages", ['body' => 'Mine now'])->assertNotFound();

    expect($conversation->messages()->count())->toBe(1);
});

test('a deleted client cannot be answered', function () {
    [, $villain] = $this->signInWithVillain();
    $client = User::factory()->create(['name' => 'Gone Client']);
    $conversation = conversationBetween($client, $villain);
    $client->delete();

    $this->postJson("/api/dashboard/conversations/{$conversation->id}/messages", ['body' => 'Hello?'])->assertConflict();

    $this->getJson("/api/dashboard/conversations/{$conversation->id}")
        ->assertOk()
        ->assertJsonPath('data.client', null)
        ->assertJsonPath('data.open', false)
        ->assertDontSee('Gone Client');
});

test('the conversations pages are guarded', function () {
    $this->assertVillainPagesAreGuarded([
        ['GET', '/api/dashboard/conversations'],
        ['GET', '/api/dashboard/conversations/1'],
        ['POST', '/api/dashboard/conversations/1/messages'],
    ]);
});
