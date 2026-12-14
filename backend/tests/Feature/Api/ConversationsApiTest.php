<?php

use App\Models\Conversation;
use App\Models\User;
use App\Models\Villain;

beforeEach(function () {
    // Requests come from the SPA, as Sanctum's stateful check expects
    $this->withHeader('Referer', config('app.frontend_url').'/');
});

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

test('a client writes to a villain and the conversation starts', function () {
    $client = User::factory()->create(['name' => 'Jane Client']);
    $villain = $this->createVillain(name: 'Joker');

    $this->actingAs($client)
        ->postJson("/api/villains/{$villain->id}/conversation", ['body' => 'Can you ruin my rival?'])
        ->assertCreated()
        ->assertJsonPath('data.villain.name', 'Joker')
        ->assertJsonPath('data.client.name', 'Jane Client')
        ->assertJsonPath('data.open', true)
        ->assertJsonPath('data.last_message.body', 'Can you ruin my rival?')
        ->assertJsonPath('data.last_message.from_villain', false)
        ->assertJsonMissingPath('data.client.email');

    $this->assertDatabaseHas('conversations', ['villain_id' => $villain->id, 'user_id' => $client->id]);
});

test('writing again from the villain page continues the same conversation', function () {
    $client = User::factory()->create();
    $villain = $this->createVillain();
    $this->actingAs($client);

    $first = $this->postJson("/api/villains/{$villain->id}/conversation", ['body' => 'Hello'])->json('data.id');
    $second = $this->postJson("/api/villains/{$villain->id}/conversation", ['body' => 'Again'])->json('data.id');

    expect($second)->toBe($first);
    expect(Conversation::find($first)->messages()->pluck('body')->all())->toBe(['Hello', 'Again']);
});

test('a client lists its conversations latest first with unread counts', function () {
    $client = User::factory()->create();
    $older = conversationBetween($client, $this->createVillain(name: 'Older'));
    $this->travel(1)->minutes();
    $newer = conversationBetween($client, $this->createVillain(name: 'Newer'));
    $newer->addMessage(fromVillain: true, body: 'Deal.');
    $newer->addMessage(fromVillain: true, body: 'Half up front.');
    conversationBetween(User::factory()->create(), $this->createVillain(name: 'Not Yours'));

    $this->actingAs($client)
        ->getJson('/api/conversations')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.id', $newer->id)
        ->assertJsonPath('data.0.unread', 2)
        ->assertJsonPath('data.0.last_message.body', 'Half up front.')
        ->assertJsonPath('data.1.id', $older->id)
        ->assertJsonPath('data.1.unread', 0)
        ->assertJsonMissingPath('data.0.messages');
});

test('opening a conversation shows its messages and reads the villain replies', function () {
    $client = User::factory()->create();
    $conversation = conversationBetween($client, $this->createVillain());
    $conversation->addMessage(fromVillain: true, body: 'Deal.');

    $this->actingAs($client)
        ->getJson("/api/conversations/{$conversation->id}")
        ->assertOk()
        ->assertJsonCount(2, 'data.messages')
        ->assertJsonPath('data.messages.0.body', 'Can you ruin my rival?')
        ->assertJsonPath('data.messages.1.body', 'Deal.')
        ->assertJsonPath('data.messages.1.from_villain', true);

    expect($conversation->messages()->where('from_villain', true)->whereNull('read_at')->count())->toBe(0);
    // The client's own message stays unread until the villain opens it
    expect($conversation->messages()->where('from_villain', false)->whereNull('read_at')->count())->toBe(1);
});

test('a client replies in its conversation', function () {
    $client = User::factory()->create();
    $conversation = conversationBetween($client, $this->createVillain());

    $this->actingAs($client)
        ->postJson("/api/conversations/{$conversation->id}/messages", ['body' => 'When can you start?'])
        ->assertCreated()
        ->assertJsonPath('data.body', 'When can you start?')
        ->assertJsonPath('data.from_villain', false);

    expect($conversation->fresh()->messages()->count())->toBe(2);
});

test('a client cannot read or reply in another accounts conversation', function () {
    $conversation = conversationBetween(User::factory()->create(), $this->createVillain());
    $this->actingAs(User::factory()->create());

    $this->getJson("/api/conversations/{$conversation->id}")->assertNotFound();
    $this->postJson("/api/conversations/{$conversation->id}/messages", ['body' => 'Hi'])->assertNotFound();

    expect($conversation->messages()->count())->toBe(1);
});

test('nobody writes to their own villain', function () {
    $owner = User::factory()->create();
    $villain = $this->createVillain($owner);

    $this->actingAs($owner)
        ->postJson("/api/villains/{$villain->id}/conversation", ['body' => 'Talking to myself'])
        ->assertForbidden();

    $this->assertDatabaseCount('conversations', 0);
});

test('the message is validated', function () {
    $villain = $this->createVillain();
    $this->actingAs(User::factory()->create());

    $this->postJson("/api/villains/{$villain->id}/conversation", ['body' => ''])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('body');
    $this->postJson("/api/villains/{$villain->id}/conversation", ['body' => str_repeat('a', 2001)])
        ->assertJsonValidationErrors('body');

    $this->assertDatabaseCount('conversations', 0);
});

test('a hidden villain gets no new messages but its conversations stay readable', function () {
    $client = User::factory()->create();
    $villain = $this->createVillain();
    $conversation = conversationBetween($client, $villain);
    $villain->delete();
    $this->actingAs($client);

    $this->postJson("/api/villains/{$villain->id}/conversation", ['body' => 'Hello?'])->assertNotFound();
    $this->postJson("/api/conversations/{$conversation->id}/messages", ['body' => 'Hello?'])->assertConflict();

    $this->getJson("/api/conversations/{$conversation->id}")
        ->assertOk()
        ->assertJsonPath('data.villain', null)
        ->assertJsonPath('data.open', false)
        ->assertJsonCount(1, 'data.messages');
});

test('only verified accounts have conversations', function () {
    $villain = $this->createVillain();

    $this->getJson('/api/conversations')->assertUnauthorized();
    $this->postJson("/api/villains/{$villain->id}/conversation", ['body' => 'Hi'])->assertUnauthorized();

    $this->actingAs(User::factory()->unverified()->create());
    $this->getJson('/api/conversations')->assertForbidden();
    $this->postJson("/api/villains/{$villain->id}/conversation", ['body' => 'Hi'])->assertForbidden();
});

test('sending messages is rate limited', function () {
    $villain = $this->createVillain();
    $this->actingAs(User::factory()->create());

    foreach (range(1, 10) as $attempt) {
        $this->postJson("/api/villains/{$villain->id}/conversation", ['body' => "Message {$attempt}"])->assertCreated();
    }

    $this->postJson("/api/villains/{$villain->id}/conversation", ['body' => 'One too many'])->assertTooManyRequests();
});
